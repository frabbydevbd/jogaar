<?php

namespace Tests\Feature\Auth;

use App\Models\PhoneOtp;
use App\Models\User;
use App\Services\Sms\SmsManager;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class PhoneLoginTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{to: string, message: string}> */
    protected array $sent = [];

    protected bool $failSending = false;

    /** Phone sign-in on, with a sender that records messages instead of sending. */
    protected function enablePhoneLogin(): void
    {
        $test = $this;
        $this->app->instance(SmsManager::class, new class($test) extends SmsManager
        {
            public function __construct(private PhoneLoginTest $test) {}

            public function sender(): ?SmsSender
            {
                $test = $this->test;

                return new class($test) implements SmsSender
                {
                    public function __construct(private PhoneLoginTest $test) {}

                    public function send(string $to, string $message): void
                    {
                        $this->test->record($to, $message);
                    }
                };
            }
        });
    }

    public function record(string $to, string $message): void
    {
        if ($this->failSending) {
            throw new RuntimeException('provider down');
        }
        $this->sent[] = ['to' => $to, 'message' => $message];
    }

    protected function lastCode(): string
    {
        preg_match('/\b(\d{6})\b/', end($this->sent)['message'], $m);

        return $m[1];
    }

    protected function requestCode(string $phone = '01712345678')
    {
        return $this->postJson('/api/v1/auth/phone/code', ['phone' => $phone]);
    }

    // --- Off until configured -------------------------------------------

    public function test_phone_login_is_off_and_hidden_until_an_sms_provider_is_configured(): void
    {
        config(['services.sms.driver' => null]);

        $this->requestCode()->assertNotFound();
        $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01712345678', 'code' => '123456'])->assertNotFound();
        $this->getJson('/api/v1/site-settings')->assertJsonPath('data.phone_login_enabled', false);
    }

    public function test_the_log_driver_never_counts_as_configured_in_production(): void
    {
        config(['services.sms.driver' => 'log']);
        $this->assertTrue(app(SmsManager::class)->isConfigured());

        $this->app['env'] = 'production';
        $this->assertFalse(app(SmsManager::class)->isConfigured());
    }

    public function test_bulksmsbd_needs_credentials_and_sends_the_expected_request(): void
    {
        config(['services.sms.driver' => 'bulksmsbd', 'services.sms.sender_id' => null, 'services.sms.bulksmsbd.api_key' => null]);
        $this->getJson('/api/v1/site-settings')->assertJsonPath('data.phone_login_enabled', false);

        config(['services.sms.sender_id' => '8809617000000', 'services.sms.bulksmsbd.api_key' => 'secret-key']);
        Http::fake(['bulksmsbd.net/*' => Http::response(['response_code' => 202, 'success_message' => 'SMS Submitted Successfully'])]);

        $this->getJson('/api/v1/site-settings')->assertJsonPath('data.phone_login_enabled', true);
        $this->requestCode('01712-345678')->assertOk()->assertJsonPath('data.phone', '+8801712345678');

        Http::assertSent(fn ($request) => $request['api_key'] === 'secret-key'
            && $request['senderid'] === '8809617000000'
            && $request['number'] === '8801712345678'
            && preg_match('/code is \d{6}\./', $request['message']));
    }

    public function test_the_secret_api_key_is_never_exposed_publicly(): void
    {
        config(['services.sms.driver' => 'bulksmsbd', 'services.sms.sender_id' => 'X', 'services.sms.bulksmsbd.api_key' => 'secret-key']);

        $this->assertStringNotContainsString('secret-key', $this->getJson('/api/v1/site-settings')->getContent());
    }

    // --- Sign up / log in -------------------------------------------------

    public function test_a_new_number_signs_up_after_giving_a_name_and_the_code_survives_the_name_prompt(): void
    {
        $this->enablePhoneLogin();

        $this->requestCode('+880 1712 345678')->assertOk();
        $code = $this->lastCode();
        $this->assertSame('+8801712345678', end($this->sent)['to']);

        // No account yet and no name: asked for a name, code not used up.
        $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01712345678', 'code' => $code])
            ->assertStatus(422)->assertJsonValidationErrors('name');

        $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01712345678', 'code' => $code, 'name' => 'Rahim Uddin'])
            ->assertCreated()->assertJsonPath('meta.created', true)->assertJsonPath('data.phone_verified', true);

        $user = User::where('phone', '+8801712345678')->firstOrFail();
        $this->assertNull($user->email);
        $this->assertNotNull($user->phone_verified_at);
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.name', 'Rahim Uddin');
    }

    public function test_an_existing_verified_number_logs_in(): void
    {
        $this->enablePhoneLogin();
        $user = User::factory()->create(['phone' => '+8801812345678']);
        $user->forceFill(['phone_verified_at' => now()])->save();

        $this->requestCode('01812345678')->assertOk();
        $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01812345678', 'code' => $this->lastCode()])
            ->assertOk()->assertJsonPath('meta.created', false)->assertJsonPath('data.id', $user->id);
    }

    public function test_an_unverified_profile_phone_never_grants_access_to_that_account(): void
    {
        $this->enablePhoneLogin();
        // Someone typed this number into their profile — never proven.
        $other = User::factory()->create(['phone' => '+8801912345678']);

        $this->requestCode('01912345678')->assertOk();
        $response = $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01912345678', 'code' => $this->lastCode(), 'name' => 'Real Owner'])
            ->assertCreated();

        $this->assertNotSame($other->id, $response->json('data.id'));
    }

    public function test_a_deactivated_account_cannot_log_in_by_phone(): void
    {
        $this->enablePhoneLogin();
        $user = User::factory()->create(['phone' => '+8801612345678', 'status' => User::STATUS_INACTIVE]);
        $user->forceFill(['phone_verified_at' => now()])->save();

        $this->requestCode('01612345678');
        $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01612345678', 'code' => $this->lastCode()])
            ->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->assertGuest();
    }

    // --- Code rules ---------------------------------------------------------

    public function test_invalid_numbers_are_rejected(): void
    {
        $this->enablePhoneLogin();

        foreach (['12345', '01212345678', '+14155550100', 'abc'] as $bad) {
            $this->requestCode($bad)->assertStatus(422)->assertJsonValidationErrors('phone');
        }
        $this->assertSame([], $this->sent);
    }

    public function test_five_wrong_guesses_kill_the_code(): void
    {
        $this->enablePhoneLogin();
        $this->requestCode();
        $code = $this->lastCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01712345678', 'code' => $wrong, 'name' => 'X'])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01712345678', 'code' => $code, 'name' => 'X'])
            ->assertStatus(422)->assertJsonValidationErrors('code');
        $this->assertGuest();
    }

    public function test_codes_expire_after_five_minutes(): void
    {
        $this->enablePhoneLogin();
        $this->requestCode();
        $code = $this->lastCode();

        $this->travel(6)->minutes();

        $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01712345678', 'code' => $code, 'name' => 'X'])
            ->assertStatus(422)->assertJsonValidationErrors('code');
    }

    public function test_resend_waits_a_minute_and_only_the_newest_code_works(): void
    {
        $this->enablePhoneLogin();
        $this->requestCode()->assertOk();
        $first = $this->lastCode();

        $this->requestCode()->assertStatus(422)->assertJsonValidationErrors('phone');

        $this->travel(61)->seconds();
        $this->requestCode()->assertOk();
        $second = $this->lastCode();

        if ($first !== $second) {
            $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01712345678', 'code' => $first, 'name' => 'X'])->assertStatus(422);
        }
        $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01712345678', 'code' => $second, 'name' => 'X'])->assertCreated();
    }

    public function test_at_most_five_codes_per_number_per_hour(): void
    {
        $this->enablePhoneLogin();

        for ($i = 0; $i < 5; $i++) {
            $this->requestCode()->assertOk();
            $this->travel(61)->seconds();
        }

        $this->requestCode()->assertStatus(422)->assertJsonValidationErrors('phone');
    }

    public function test_codes_are_stored_hashed_and_a_failed_sms_leaves_no_usable_code(): void
    {
        $this->enablePhoneLogin();
        $this->requestCode();
        $code = $this->lastCode();

        $this->assertNotSame($code, PhoneOtp::first()->code_hash);
        $this->assertStringNotContainsString($code, json_encode(PhoneOtp::all()->toArray()));

        $this->travel(61)->seconds();
        $this->failSending = true;
        $this->requestCode('01512345678')->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->assertSame(0, PhoneOtp::where('phone', '+8801512345678')->count());
    }

    // --- Linking a phone to an existing account -------------------------------

    public function test_an_email_account_can_add_a_phone_and_then_sign_in_with_it(): void
    {
        $this->enablePhoneLogin();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/user/phone/code', ['phone' => '01712345678'])->assertOk();
        $this->actingAs($user)->postJson('/api/v1/user/phone/verify', ['phone' => '01712345678', 'code' => $this->lastCode()])
            ->assertOk()->assertJsonPath('data.phone_verified', true)->assertJsonPath('data.phone', '+8801712345678');

        $this->post('/api/v1/auth/logout');
        $this->app['auth']->forgetGuards();

        $this->travel(61)->seconds();
        $this->requestCode('01712345678')->assertOk();
        $this->postJson('/api/v1/auth/phone/verify', ['phone' => '01712345678', 'code' => $this->lastCode()])
            ->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_a_number_verified_by_another_account_cannot_be_linked(): void
    {
        $this->enablePhoneLogin();
        $owner = User::factory()->create(['phone' => '+8801712345678']);
        $owner->forceFill(['phone_verified_at' => now()])->save();
        $other = User::factory()->create();

        $this->actingAs($other)->postJson('/api/v1/user/phone/code', ['phone' => '01712345678'])->assertOk();
        $this->actingAs($other)->postJson('/api/v1/user/phone/verify', ['phone' => '01712345678', 'code' => $this->lastCode()])
            ->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->assertNull($other->fresh()->phone_verified_at);
    }

    // --- Profile rules for phone accounts --------------------------------------

    public function test_phone_only_accounts_may_leave_email_empty_but_cannot_retype_their_verified_number(): void
    {
        $phoneUser = User::factory()->create(['email' => null, 'phone' => '+8801712345678']);
        $phoneUser->forceFill(['phone_verified_at' => now()])->save();

        $this->actingAs($phoneUser)->putJson('/api/v1/user/profile', ['name' => 'New Name', 'phone' => '+8801712345678'])->assertOk();
        $this->assertSame('New Name', $phoneUser->fresh()->name);

        $this->actingAs($phoneUser)->putJson('/api/v1/user/profile', ['name' => 'New Name', 'phone' => '01899999999'])
            ->assertStatus(422)->assertJsonValidationErrors('phone');

        $emailUser = User::factory()->create();
        $this->actingAs($emailUser)->putJson('/api/v1/user/profile', ['name' => 'X'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
    }
}
