<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreAcademicSessionRequest;
use App\Http\Requests\Academic\UpdateAcademicSessionRequest;
use App\Http\Resources\AcademicSessionResource;
use App\Models\AcademicSession;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AcademicSessionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', AcademicSession::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = AcademicSession::query()->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('is_current')) {
            $query->where('is_current', $request->boolean('is_current'));
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $sessions = $query->orderByDesc('is_current')->orderByDesc('start_date')->paginate($perPage);

        return $this->successResponse(
            AcademicSessionResource::collection($sessions),
            'Academic sessions retrieved successfully.',
        );
    }

    public function store(StoreAcademicSessionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $academicSession = DB::transaction(function () use ($validated): AcademicSession {
            if (! empty($validated['is_current'])) {
                AcademicSession::query()
                    ->where('branch_id', $validated['branch_id'])
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }

            return AcademicSession::query()->create($validated);
        });

        return $this->successResponse(
            new AcademicSessionResource($academicSession),
            'Academic session created successfully.',
            201,
        );
    }

    public function show(AcademicSession $academicSession): JsonResponse
    {
        Gate::authorize('view', $academicSession);

        return $this->successResponse(
            new AcademicSessionResource($academicSession),
            'Academic session retrieved successfully.',
        );
    }

    public function update(UpdateAcademicSessionRequest $request, AcademicSession $academicSession): JsonResponse
    {
        $validated = $request->validated();

        $academicSession = DB::transaction(function () use ($academicSession, $validated): AcademicSession {
            if (! empty($validated['is_current'])) {
                AcademicSession::query()
                    ->where('branch_id', $academicSession->branch_id)
                    ->whereKeyNot($academicSession->id)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }

            $academicSession->update($validated);

            return $academicSession->refresh();
        });

        return $this->successResponse(
            new AcademicSessionResource($academicSession),
            'Academic session updated successfully.',
        );
    }

    public function destroy(AcademicSession $academicSession): JsonResponse
    {
        Gate::authorize('delete', $academicSession);

        $academicSession->delete();

        return $this->successResponse(null, 'Academic session deleted successfully.');
    }
}
