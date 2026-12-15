<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreStaffRequest;
use App\Http\Requests\Staff\UpdateStaffRequest;
use App\Http\Resources\StaffResource;
use App\Models\Admin;
use App\Models\Branch;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class StaffController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Staff::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Staff::query()->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('department')) {
            $query->where('department', $request->string('department')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('surname', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('employee_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $staff = $query->latest()->paginate($perPage);

        return $this->successResponse(
            StaffResource::collection($staff),
            'Staff retrieved successfully.',
        );
    }

    public function store(StoreStaffRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $branchId = $validated['branch_id']
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);

        $branch = Branch::query()->findOrFail($branchId);

        if (empty($validated['employee_number'])) {
            $validated['employee_number'] = $this->generateEmployeeNumber($branch);
        }

        if ($request->hasFile('profile_picture')) {
            $validated['profile_picture'] = $request->file('profile_picture')->store('staff-passports', 'public');
        }

        $validated['branch_id'] = $branch->id;
        $validated['joined_at'] ??= now()->toDateString();

        $staff = Staff::query()->create($validated);

        return $this->successResponse(
            new StaffResource($staff),
            'Staff created successfully.',
            201,
        );
    }

    public function show(Staff $staff): JsonResponse
    {
        Gate::authorize('view', $staff);

        return $this->successResponse(
            new StaffResource($staff),
            'Staff retrieved successfully.',
        );
    }

    public function update(UpdateStaffRequest $request, Staff $staff): JsonResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('profile_picture')) {
            $validated['profile_picture'] = $request->file('profile_picture')->store('staff-passports', 'public');
        }

        $staff->update($validated);

        return $this->successResponse(
            new StaffResource($staff->refresh()),
            'Staff updated successfully.',
        );
    }

    public function destroy(Staff $staff): JsonResponse
    {
        Gate::authorize('delete', $staff);

        $staff->delete();

        return $this->successResponse(null, 'Staff deleted successfully.');
    }

    protected function generateEmployeeNumber(Branch $branch): string
    {
        $prefix = Str::upper($branch->code).'/STF/'.now()->format('Y').'/';
        $count = Staff::withTrashed()
            ->where('branch_id', $branch->id)
            ->where('employee_number', 'like', $prefix.'%')
            ->count();

        do {
            $count++;
            $candidate = $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
        } while (Staff::withTrashed()->where('employee_number', $candidate)->exists());

        return $candidate;
    }
}
