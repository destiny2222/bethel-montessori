<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\SwitchBranchRequest;
use App\Http\Resources\BranchResource;
use App\Http\Resources\UserResource;
use App\Models\Admin;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        $token = $request->user()?->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return $this->successResponse(null, 'Logged out successfully.');
    }
}
