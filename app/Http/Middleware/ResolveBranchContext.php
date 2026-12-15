<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveBranchContext
{
    /**
     * Handle an incoming request and resolve the current branch context.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $requestedBranchId = $request->header('X-Branch-Id') ?? $request->input('branch_id');

        if ($requestedBranchId !== null) {
            $branch = Branch::query()->find($requestedBranchId);

            if (! $branch || ! $branch->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'The specified branch was not found or is inactive.',
                ], 404);
            }

            if ($user && method_exists($user, 'canAccessBranch') && ! $user->canAccessBranch($branch)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have access to this branch.',
                ], 403);
            }

            app()->instance('current_branch', $branch);
            app()->instance('current_branch_id', $branch->id);

            return $next($request);
        }

        if ($user && ! empty($user->branch_id)) {
            $branch = $user->currentBranch;

            if ($branch && $branch->is_active) {
                app()->instance('current_branch', $branch);
                app()->instance('current_branch_id', $branch->id);
            }
        }

        return $next($request);
    }
}
