<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\StoreBranchRequest;
use App\Http\Requests\Branch\UpdateBranchRequest;
use App\Http\Resources\BranchResource;
use App\Models\Admin;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BranchController extends Controller
{
    /**
     * Display a listing of branches (publicly accessible, scoped when authenticated).
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User|Admin|null $user */
        $user = $request->user('sanctum') ?? $request->user();

        $query = Branch::query();

        if ($user) {
            if (! $user->isSuperAdmin()) {
                $accessibleIds = $user->accessibleBranches()->pluck('id');
                if ($user->branch_id) {
                    $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
                }
                $query->whereIn('id', $accessibleIds);
            }
        } else {
            if (! $request->has('is_active')) {
                $query->where('is_active', true);
            }
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('all') || $request->query('paginate') === 'false') {
            $branches = $query->orderByDesc('is_main')->orderBy('name')->get();

            return $this->successResponse(
                BranchResource::collection($branches),
                'Branches retrieved successfully.',
            );
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $branches = $query->orderByDesc('is_main')->orderBy('name')->paginate($perPage);

        return $this->successResponse(
            BranchResource::collection($branches),
            'Branches retrieved successfully.',
        );
    }

    /**
     * Fetch all active branches without pagination (for public dropdowns, selectors, and landing pages).
     */
    public function all(Request $request): JsonResponse
    {
        /** @var User|Admin|null $user */
        $user = $request->user('sanctum') ?? $request->user();

        $query = Branch::query();

        if ($user && ! $user->isSuperAdmin()) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('id', $accessibleIds);
        } elseif (! $user) {
            if (! $request->has('is_active')) {
                $query->where('is_active', true);
            }
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $branches = $query->orderByDesc('is_main')->orderBy('name')->get();

        return $this->successResponse(
            BranchResource::collection($branches),
            'All branches retrieved successfully.',
        );
    }

    /**
     * Store a newly created branch in storage.
     */
    public function store(StoreBranchRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $branch = DB::transaction(function () use ($validated): Branch {
            if (! empty($validated['is_main'])) {
                Branch::query()->where('is_main', true)->update(['is_main' => false]);
            }

            return Branch::query()->create($validated);
        });

        return $this->successResponse(
            new BranchResource($branch),
            'Branch created successfully.',
            201,
        );
    }

    /**
     * Display the specified branch (publicly accessible if active).
     */
    public function show(Request $request, Branch $branch): JsonResponse
    {
        /** @var User|Admin|null $user */
        $user = $request->user('sanctum') ?? $request->user();

        if ($user) {
            Gate::authorize('view', $branch);
        } elseif (! $branch->is_active) {
            abort(404, 'Branch not found or inactive.');
        }

        return $this->successResponse(
            new BranchResource($branch),
            'Branch retrieved successfully.',
        );
    }

    /**
     * Update the specified branch in storage.
     */
    public function update(UpdateBranchRequest $request, Branch $branch): JsonResponse
    {
        $validated = $request->validated();

        $branch = DB::transaction(function () use ($branch, $validated): Branch {
            if (! empty($validated['is_main'])) {
                Branch::query()
                    ->whereKeyNot($branch->id)
                    ->where('is_main', true)
                    ->update(['is_main' => false]);
            }

            $branch->update($validated);

            return $branch->refresh();
        });

        return $this->successResponse(
            new BranchResource($branch),
            'Branch updated successfully.',
        );
    }

    /**
     * Soft-delete the specified branch.
     */
    public function destroy(Branch $branch): JsonResponse
    {
        Gate::authorize('delete', $branch);

        if ($branch->is_main) {
            return $this->errorResponse('Cannot delete the main branch.', 422);
        }

        $branch->delete();

        return $this->successResponse(null, 'Branch deleted successfully.');
    }
}
