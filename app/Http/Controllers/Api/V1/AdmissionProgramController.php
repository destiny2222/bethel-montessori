<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdmissionProgramResource;
use App\Models\AdmissionProgram;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdmissionProgramController extends Controller
{
    /**
     * Public endpoint: List admission programs.
     * GET /api/v1/programs
     */
    public function index(Request $request): JsonResponse
    {
        $branchId = $request->input('branch_id');
        $branchCode = $request->input('branch');

        if (! $branchId && $branchCode) {
            $branchId = Branch::query()->where('code', $branchCode)->value('id');
        }

        $query = AdmissionProgram::query()->with('branch');

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        } else {
            // Default to active programs for public consumers
            $query->where('is_active', true);
        }

        if ($branchId) {
            $query->where(function ($q) use ($branchId): void {
                $q->where('branch_id', $branchId)
                    ->orWhereNull('branch_id');
            });
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $programs = $query->orderBy('sort_order')->orderBy('name')->get();

        return $this->successResponse(
            AdmissionProgramResource::collection($programs),
            'Admission programs retrieved successfully.',
        );
    }

    /**
     * Public endpoint: Show a single admission program.
     * GET /api/v1/programs/{program}
     */
    public function show(AdmissionProgram $program): JsonResponse
    {
        return $this->successResponse(
            new AdmissionProgramResource($program->load('branch')),
            'Admission program retrieved successfully.',
        );
    }

    /**
     * Protected endpoint: Create an admission program (Super Admin & School Admin).
     * POST /api/v1/programs
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'branch_id' => ['nullable', 'uuid', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50'],
            'age_range' => ['required', 'string', 'max:50'],
            'fee_amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = Str::slug($validated['code']);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        $program = AdmissionProgram::query()->create($validated);

        return $this->successResponse(
            new AdmissionProgramResource($program->load('branch')),
            'Admission program created successfully.',
            201,
        );
    }

    /**
     * Protected endpoint: Update an admission program (Super Admin & School Admin).
     * PUT /api/v1/programs/{program}
     */
    public function update(Request $request, AdmissionProgram $program): JsonResponse
    {
        $this->authorizeAdmin($request, $program->branch_id);

        $validated = $request->validate([
            'branch_id' => ['nullable', 'uuid', 'exists:branches,id'],
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'code' => ['sometimes', 'required', 'string', 'max:50'],
            'age_range' => ['sometimes', 'required', 'string', 'max:50'],
            'fee_amount' => ['sometimes', 'required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (isset($validated['code'])) {
            $validated['code'] = Str::slug($validated['code']);
        }

        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $program->update($validated);

        return $this->successResponse(
            new AdmissionProgramResource($program->refresh()->load('branch')),
            'Admission program updated successfully.',
        );
    }

    /**
     * Protected endpoint: Delete an admission program (Super Admin & School Admin).
     * DELETE /api/v1/programs/{program}
     */
    public function destroy(Request $request, AdmissionProgram $program): JsonResponse
    {
        $this->authorizeAdmin($request, $program->branch_id);

        $program->delete();

        return $this->successResponse(
            null,
            'Admission program deleted successfully.',
        );
    }

    protected function authorizeAdmin(Request $request, ?string $branchId = null): void
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        if ($user->isSuperAdmin()) {
            return;
        }

        if (! $user->hasRole('school_admin') && ! $user->hasPermissionTo('settings.manage')) {
            abort(403, 'Unauthorized. Only Super Admin and School Admin can manage admission programs.');
        }

        $targetBranch = $branchId ?? $request->input('branch_id');
        if ($targetBranch && ! $user->canAccessBranch($targetBranch)) {
            abort(403, 'Unauthorized to manage programs for this branch.');
        }
    }
}
