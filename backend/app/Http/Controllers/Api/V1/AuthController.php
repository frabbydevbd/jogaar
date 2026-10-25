<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\GoogleLoginRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Services\AuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        protected AuthenticationService $authService,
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
