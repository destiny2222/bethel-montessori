<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Certificate\StoreCertificateTemplateRequest;
use App\Http\Resources\CertificateTemplateResource;
use App\Models\CertificateTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CertificateTemplateController extends Controller
{
    /**
     * Display a paginated listing of certificate templates in the user's accessible branches.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', CertificateTemplate::class);

        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $certificateTemplates = CertificateTemplate::query()
            ->accessibleBy($request->user())
            ->latest()
            ->paginate($perPage);

        return $this->successResponse(
            CertificateTemplateResource::collection($certificateTemplates),
            'Certificate templates retrieved successfully.',
        );
    }

    /**
     * Store a newly created certificate template.
     */
    public function store(StoreCertificateTemplateRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [CertificateTemplate::class, $branchId]);

        $template = CertificateTemplate::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return $this->successResponse(
            new CertificateTemplateResource($template),
            'Certificate template created successfully.',
            201,
        );
    }

    /**
     * Display the specified certificate template.
     */
    public function show(CertificateTemplate $certificateTemplate): JsonResponse
    {
        Gate::authorize('view', $certificateTemplate);

        return $this->successResponse(
            new CertificateTemplateResource($certificateTemplate),
            'Certificate template retrieved successfully.',
        );
    }

    /**
     * Update the specified certificate template.
     */
    public function update(StoreCertificateTemplateRequest $request, CertificateTemplate $certificateTemplate): JsonResponse
    {
        Gate::authorize('update', $certificateTemplate);

        $certificateTemplate->update($request->validated());

        return $this->successResponse(
            new CertificateTemplateResource($certificateTemplate->fresh()),
            'Certificate template updated successfully.',
        );
    }

    /**
     * Remove the specified certificate template.
     */
    public function destroy(CertificateTemplate $certificateTemplate): JsonResponse
    {
        Gate::authorize('delete', $certificateTemplate);

        $certificateTemplate->delete();

        return $this->successResponse(null, 'Certificate template deleted successfully.');
    }
}
