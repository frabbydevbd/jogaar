<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\GoogleLoginRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\PhoneCodeRequest;
use App\Http\Requests\Auth\PhoneVerifyRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\PhoneOtp;
use App\Services\AuthenticationService;
use App\Services\PhoneAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        protected AuthenticationService $authService,
        protected PhoneAuthService $phoneAuth,
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->register($request->validated(), $request);

        return ApiResponse::success(new UserResource($user), 'Registered successfully.', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->authService->login($request->validated(), $request);

        return ApiResponse::success(new UserResource($user), 'Logged in successfully.');
    }

    /**
     * "Sign in with Google" — 201 + `meta.created: true` when this created a
     * new account, 200 when it logged into (or linked) an existing one.
     */
    public function google(GoogleLoginRequest $request): JsonResponse
    {
        [$user, $created] = $this->authService->loginWithGoogle($request->validated('credential'), $request);

        return ApiResponse::success(
            new UserResource($user),
            $created ? 'Registered successfully.' : 'Logged in successfully.',
            $created ? 201 : 200,
            ['created' => $created],
        );
    }

    /**
     * Phone sign-in, step 1: SMS a one-time code. 404 while phone sign-in
     * is off (no SMS provider configured) — see PhoneAuthService.
     */
    public function phoneCode(PhoneCodeRequest $request): JsonResponse
    {
        if (! $this->phoneAuth->isEnabled()) {
            return ApiResponse::error('Phone sign-in is not enabled.', [], 404);
        }

        $result = $this->phoneAuth->sendCode($request->validated('phone'), PhoneOtp::PURPOSE_LOGIN, $request->ip());

        return ApiResponse::success($result, 'Code sent.');
    }

    /**
     * Phone sign-in, step 2: the code logs into the account with that
     * verified number, or creates one (needs `name`). 201 + `meta.created`
     * for a new account, like Google sign-in.
     */
    public function phoneVerify(PhoneVerifyRequest $request): JsonResponse
    {
        if (! $this->phoneAuth->isEnabled()) {
            return ApiResponse::error('Phone sign-in is not enabled.', [], 404);
        }

        $data = $request->validated();
        [$user, $created] = $this->phoneAuth->login($data['phone'], $data['code'], $data['name'] ?? null, $request);

        return ApiResponse::success(
            new UserResource($user),
            $created ? 'Registered successfully.' : 'Logged in successfully.',
            $created ? 201 : 200,
            ['created' => $created],
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request);

        return ApiResponse::success(null, 'Logged out successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($request->user()), 'OK');
    }

    /**
     * Always the same generic response, whether or not the email exists —
     * see AuthenticationService::forgotPassword() and docs/API_DOCUMENTATION.md §2.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->authService->forgotPassword($request->validated('email'));

        return ApiResponse::success(null, 'If an account exists for that email, a password reset link has been sent.');
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->authService->resetPassword($request->validated());

        return ApiResponse::success(null, 'Your password has been reset successfully.');
    }
}
