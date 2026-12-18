<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    /**
     * Display a paginated listing of audit logs in the user's accessible branches.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', AuditLog::class);

        $query = AuditLog::query()->accessibleBy($request->user());

        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }

        if ($request->filled('auditable_type')) {
            $query->where('auditable_type', $request->string('auditable_type'));
        }

        $perPage = min(max($request->integer('per_page', 50), 1), 100);

        return $this->successResponse(
            AuditLogResource::collection($query->latest('created_at')->paginate($perPage)),
            'Audit logs retrieved successfully.',
        );
    }

    /**
     * Display the specified audit log entry.
     */
    public function show(AuditLog $auditLog): JsonResponse
    {
        Gate::authorize('view', $auditLog);

        return $this->successResponse(
            new AuditLogResource($auditLog),
            'Audit log retrieved successfully.',
        );
    }
}
