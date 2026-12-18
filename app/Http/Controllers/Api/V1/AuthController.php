<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SwitchBranchRequest;
use App\Http\Resources\BranchResource;
use App\Http\Resources\UserResource;
use App\Models\Admin;
use App\Models\Branch;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Authenticate a User or Admin and issue a Sanctum API token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $account = $request->authenticate();

        if (empty($account->branch_id)) {
            $defaultBranch = $account->accessibleBranches()->first()
                ?? Branch::query()->active()->orderByDesc('is_main')->first();

            if ($defaultBranch !== null && $account->canAccessBranch($defaultBranch)) {
                $account->update(['branch_id' => $defaultBranch->id]);
                $account->load('currentBranch');
            }
        } else {
            $account->load('currentBranch');
        }

        $deviceName = $request->string('device_name', 'api-client')->toString() ?: 'api-client';
        $token = $account->createToken($deviceName)->plainTextToken;

        AuditLogService::record(
            action: 'auth.login',
            auditable: $account,
            actor: $account,
            newValues: ['device_name' => $deviceName],
            branchId: $account->branch_id,
        );

        return $this->successResponse([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($account),
        ], 'Authenticated successfully.');
    }

    /**
     * Return the currently authenticated user or admin along with roles, permissions, and branch context.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User|Admin $account */
        $account = $request->user();
        $account->loadMissing('currentBranch');

        return $this->successResponse(
            new UserResource($account),
            'Authenticated user retrieved successfully.',
        );
    }

    /**
     * Switch the authenticated user's active branch context.
     */
    public function switchBranch(SwitchBranchRequest $request): JsonResponse
    {
        /** @var User|Admin $account */
        $account = $request->user();
        $branch = Branch::query()->findOrFail($request->validated('branch_id'));

        if (! $branch->is_active) {
            return $this->errorResponse('Cannot switch to an inactive branch.', 422);
        }

        if (! $account->canAccessBranch($branch)) {
            return $this->errorResponse('You do not have access to this branch.', 403);
        }

        $account->update(['branch_id' => $branch->id]);
        $account->setRelation('currentBranch', $branch);

        app()->instance('current_branch', $branch);
        app()->instance('current_branch_id', $branch->id);

        return $this->successResponse([
            'current_branch' => new BranchResource($branch),
            'user' => new UserResource($account),
        ], 'Active branch switched successfully.');
    }

    /**
     * Revoke the current access token and log out.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var User|Admin $account */
        $account = $request->user();
        $token = $account->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        AuditLogService::record(
            action: 'auth.logout',
            auditable: $account,
            actor: $account,
            branchId: $account->branch_id,
        );

        return $this->successResponse(null, 'Logged out successfully.');
    }

    /**
     * Email a password reset link to the user.
     *
     * Always responds with the same message so the endpoint cannot be used to
     * discover which email addresses have accounts.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::broker('users')->sendResetLink($request->only('email'));

        if ($status === Password::ResetThrottled) {
            return $this->errorResponse(__($status), 429);
        }

        return $this->successResponse(
            null,
            'If an account exists for that email address, a password reset link has been sent.',
        );
    }

    /**
     * Reset the user's password using a valid reset token and revoke existing API tokens.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::broker('users')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();

                AuditLogService::record(
                    action: 'auth.password_reset',
                    auditable: $user,
                    actor: $user,
                    branchId: $user->branch_id,
                );

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PasswordReset) {
            return $this->errorResponse(__($status), 422, ['email' => [__($status)]]);
        }

        return $this->successResponse(null, __($status));
    }
}
