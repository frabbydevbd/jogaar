<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PhoneCodeRequest;
use App\Http\Requests\Auth\PhoneVerifyRequest;
use App\Http\Requests\User\ChangePasswordRequest;
use App\Http\Requests\User\UpdateNotificationPreferencesRequest;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\PhoneOtp;
use App\Services\PhoneAuthService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService,
        protected PhoneAuthService $phoneAuth,
    ) {}

    /** Add a phone to this account, step 1: SMS a code to the new number. */
    public function phoneCode(PhoneCodeRequest $request): JsonResponse
    {
        if (! $this->phoneAuth->isEnabled()) {
            return ApiResponse::error('Phone sign-in is not enabled.', [], 404);
        }

        return ApiResponse::success($this->phoneAuth->sendCode($request->validated('phone'), PhoneOtp::PURPOSE_LINK, $request->ip()), 'Code sent.');
    }

    /** Step 2: the code proves the number; it becomes this account's sign-in phone. */
    public function phoneVerify(PhoneVerifyRequest $request): JsonResponse
    {
        if (! $this->phoneAuth->isEnabled()) {
            return ApiResponse::error('Phone sign-in is not enabled.', [], 404);
        }

        $user = $this->phoneAuth->link($request->user(), $request->validated('phone'), $request->validated('code'));

        return ApiResponse::success(new UserResource($user), 'Phone number verified.');
    }

    public function profile(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($request->user()), 'OK');
    }

    /**
     * The notification e-mail opt-out (JSON, separate from the multipart
     * profile form). In-app notifications are unaffected.
     */
    public function updateNotificationPreferences(UpdateNotificationPreferencesRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill(['email_notifications' => $request->boolean('email_notifications')])->save();

        return ApiResponse::success(new UserResource($user), 'Notification preferences saved.');
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->userService->updateProfile($request->user(), $request->validated());

        return ApiResponse::success(new UserResource($user), 'Profile updated successfully.');
    }

    public function updatePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->userService->changePassword($request->user(), $request->validated(), $request);

        return ApiResponse::success(null, 'Password changed successfully.');
    }
}
