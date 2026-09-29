<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Http\Resources\AdminUserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->userService->list($request->query());

        return ApiResponse::paginated($paginator, AdminUserResource::class);
    }

    public function show(User $user): JsonResponse
    {
        return ApiResponse::success(new AdminUserResource($user), 'OK');
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): JsonResponse
    {
        $updated = $this->userService->updateStatus($user, $request->validated()['status']);

        return ApiResponse::success(new AdminUserResource($updated), 'User status updated successfully.');
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): JsonResponse
    {
        $updated = $this->userService->updateRole($user, $request->validated()['role'], $request->user());

        return ApiResponse::success(new AdminUserResource($updated), 'User role updated successfully.');
    }
}
