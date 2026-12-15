<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guardian\StoreGuardianRequest;
use App\Http\Requests\Guardian\UpdateGuardianRequest;
use App\Http\Resources\GuardianResource;
use App\Models\Admin;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class GuardianController extends Controller
{
    /**
     * Display a paginated listing of guardians scoped to the user's branch.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Guardian::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Guardian::query()->with('students')->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleBranchIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleBranchIds = $accessibleBranchIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleBranchIds);
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $guardians = $query->latest()->paginate($perPage);

        return $this->successResponse(
            GuardianResource::collection($guardians),
            'Guardians retrieved successfully.',
        );
    }

    /**
     * Store a newly created guardian.
     */
    public function store(StoreGuardianRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $studentIds = Arr::pull($validated, 'student_ids', []);

        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $guardian = Guardian::query()->create($validated);

        if ($studentIds !== []) {
            $guardian->students()->sync($studentIds);
        }

        return $this->successResponse(
            new GuardianResource($guardian->load('students')),
            'Guardian created successfully.',
            201,
        );
    }

    /**
     * Display the specified guardian.
     */
    public function show(Guardian $guardian): JsonResponse
    {
        Gate::authorize('view', $guardian);

        return $this->successResponse(
            new GuardianResource($guardian->load('students')),
            'Guardian retrieved successfully.',
        );
    }

    /**
     * Update the specified guardian.
     */
    public function update(UpdateGuardianRequest $request, Guardian $guardian): JsonResponse
    {
        $validated = $request->validated();
        $hasStudentIds = array_key_exists('student_ids', $validated);
        $studentIds = Arr::pull($validated, 'student_ids', []);

        $guardian->update($validated);

        if ($hasStudentIds) {
            $guardian->students()->sync($studentIds ?? []);
        }

        return $this->successResponse(
            new GuardianResource($guardian->refresh()->load('students')),
            'Guardian updated successfully.',
        );
    }

    /**
     * Soft-delete the specified guardian.
     */
    public function destroy(Guardian $guardian): JsonResponse
    {
        Gate::authorize('delete', $guardian);

        $guardian->delete();

        return $this->successResponse(null, 'Guardian deleted successfully.');
    }
}
