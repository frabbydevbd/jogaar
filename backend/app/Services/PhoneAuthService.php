<?php

namespace App\Services;

use App\Models\PhoneOtp;
use App\Models\User;
use App\Services\Sms\SmsManager;
use App\Support\BangladeshPhone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Phone + OTP sign-in (docs/API_DOCUMENTATION.md §2). Off — every method
 * refuses — until SmsManager has a working SMS driver; the frontend hides
 * the option the same way (public site-settings `phone_login_enabled`).
 *
 * Only a phone *verified by an OTP* can log in or identify an account; the
 * free-text phone on a profile is never trusted, so typing someone's number
 * into your own profile gets you nothing.
 */
class PhoneAuthService
{
    public const CODE_TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_AFTER_SECONDS = 60;

    public const MAX_CODES_PER_HOUR = 5;

    public function __construct(
        protected SmsManager $sms,
    ) {}

    public function isEnabled(): bool
    {
        return $this->sms->isConfigured();
    }

    /**
     * Send a fresh code to `phone`. Returns the normalised number and how
     * many seconds until another code may be requested.
     *
     * @return array{phone: string, expires_in: int, resend_after: int}
     */
    public function sendCode(string $phoneInput, string $purpose, ?string $ip): array
    {
        $sender = $this->sms->sender();
        if (! $sender) {
            throw ValidationException::withMessages(['phone' => ['Phone sign-in is not enabled.']]);
        }

        $phone = $this->normalizeOrFail($phoneInput);

        $latest = PhoneOtp::where('phone', $phone)->where('purpose', $purpose)->latest('id')->first();
        if ($latest && $latest->created_at->gt(now()->subSeconds(self::RESEND_AFTER_SECONDS))) {
            $wait = self::RESEND_AFTER_SECONDS - (int) $latest->created_at->diffInSeconds(now());
            throw ValidationException::withMessages(['phone' => ["Please wait {$wait} seconds before requesting another code."]]);
        }

        $sentLastHour = PhoneOtp::where('phone', $phone)->where('created_at', '>', now()->subHour())->count();
        if ($sentLastHour >= self::MAX_CODES_PER_HOUR) {
            throw ValidationException::withMessages(['phone' => ['Too many codes requested for this number. Please try again in an hour.']]);
        }

        // Only the newest code for this number/purpose can ever be used.
        PhoneOtp::where('phone', $phone)->where('purpose', $purpose)->whereNull('consumed_at')->update(['consumed_at' => now()]);

        $code = (string) random_int(100000, 999999);
        $otp = PhoneOtp::create([
            'phone' => $phone,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            'ip' => $ip,
        ]);

        // Plain ASCII keeps it to one cheap SMS segment (Bangla text is
        // billed as Unicode: 70 characters per segment instead of 160).
        $message = "Your Jogaar Bangladesh code is {$code}. It expires in ".self::CODE_TTL_MINUTES." minutes. Don't share it with anyone.";

        try {
            $sender->send($phone, $message);
        } catch (Throwable $e) {
            $otp->delete();
            Log::warning('Phone OTP could not be sent', ['phone' => $phone, 'error' => $e->getMessage()]);

            throw ValidationException::withMessages(['phone' => ["We couldn't send the code right now. Please try again in a minute."]]);
        }

        return ['phone' => $phone, 'expires_in' => self::CODE_TTL_MINUTES * 60, 'resend_after' => self::RESEND_AFTER_SECONDS];
    }

    /**
     * Log in with a verified phone, or create the account. A new account
     * needs a name: without one this answers 422 `name` and leaves the
     * code usable, so the user can just add their name and resubmit.
     *
     * @return array{0: User, 1: bool} [user, created]
     */
    public function login(string $phoneInput, string $code, ?string $name, Request $request): array
    {
        $phone = $this->normalizeOrFail($phoneInput);
        $otp = $this->checkCode($phone, PhoneOtp::PURPOSE_LOGIN, $code);

        $user = User::where('phone', $phone)->whereNotNull('phone_verified_at')->first();
        $name = trim((string) $name);

        if (! $user && $name === '') {
            throw ValidationException::withMessages(['name' => ['Tell us your name to create your account.']]);
        }

        if ($user && ! $user->isActive()) {
            throw ValidationException::withMessages(['phone' => ['This account has been deactivated.']]);
        }

        $otp->update(['consumed_at' => now()]);

        $created = false;
        if (! $user) {
            $user = User::create([
                'name' => Str::limit($name, 255, ''),
                'email' => null,
                'phone' => $phone,
                'password' => Hash::make(Str::random(64)),
                'role' => User::ROLE_USER,
            ]);
            $user->forceFill(['phone_verified_at' => now()])->save();
            $created = true;
        }

        // The session guard explicitly — the request may have resolved a
        // different default guard (e.g. sanctum) earlier.
        Auth::guard('web')->login($user, true);
        $request->session()->regenerate();

        return [$user, $created];
    }

    /**
     * Add (or replace) the verified phone on an existing account — so an
     * e-mail or Google user can also sign in with their phone.
     */
    public function link(User $user, string $phoneInput, string $code): User
    {
        $phone = $this->normalizeOrFail($phoneInput);

        $takenBy = User::where('phone', $phone)->whereNotNull('phone_verified_at')->whereKeyNot($user->id)->exists();
        if ($takenBy) {
            throw ValidationException::withMessages(['phone' => ['This number is already used by another account.']]);
        }

        $otp = $this->checkCode($phone, PhoneOtp::PURPOSE_LINK, $code);
        $otp->update(['consumed_at' => now()]);

        $user->forceFill(['phone' => $phone, 'phone_verified_at' => now()])->save();

        return $user->fresh();
    }

    /**
     * The newest unexpired, unused code for this number must match. A
     * wrong guess counts against MAX_ATTEMPTS; the code isn't consumed
     * here — the caller does that once everything else checks out.
     */
    protected function checkCode(string $phone, string $purpose, string $code): PhoneOtp
    {
        $otp = PhoneOtp::where('phone', $phone)->where('purpose', $purpose)
            ->whereNull('consumed_at')->where('expires_at', '>', now())
            ->latest('id')->first();

        if (! $otp || $otp->attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages(['code' => ['This code has expired. Please request a new one.']]);
        }

        if (! Hash::check(trim($code), $otp->code_hash)) {
            $otp->increment('attempts');
            $left = self::MAX_ATTEMPTS - $otp->attempts;

            throw ValidationException::withMessages(['code' => [$left > 0 ? "That code isn't right. {$left} attempts left." : 'Too many wrong attempts. Please request a new code.']]);
        }

        return $otp;
    }

    protected function normalizeOrFail(string $input): string
    {
        $phone = BangladeshPhone::normalize($input);

        if (! $phone) {
            throw ValidationException::withMessages(['phone' => ['Enter a valid Bangladeshi mobile number, e.g. 01712345678.']]);
        }

        return $phone;
    }
}
