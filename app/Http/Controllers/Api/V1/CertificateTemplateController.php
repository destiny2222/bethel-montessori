<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Certificate\StoreCertificateTemplateRequest;
use App\Http\Resources\CertificateTemplateResource;
use App\Models\CertificateTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CertificateTemplateController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', CertificateTemplate::class);

        $templates = CertificateTemplate::query()->latest()->paginate(25);

        return CertificateTemplateResource::collection($templates);
    }

    public function store(StoreCertificateTemplateRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);

        Gate::authorize('create', [CertificateTemplate::class, $branchId]);

        $template = CertificateTemplate::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return (new CertificateTemplateResource($template))
            ->response()
            ->setStatusCode(201);
    }

    public function show(CertificateTemplate $certificateTemplate): CertificateTemplateResource
    {
        Gate::authorize('view', $certificateTemplate);

        return new CertificateTemplateResource($certificateTemplate);
    }

    public function update(StoreCertificateTemplateRequest $request, CertificateTemplate $certificateTemplate): CertificateTemplateResource
    {
        Gate::authorize('update', $certificateTemplate);

        $certificateTemplate->update($request->validated());

        return new CertificateTemplateResource($certificateTemplate->fresh());
    }

    public function destroy(CertificateTemplate $certificateTemplate): JsonResponse
    {
        Gate::authorize('delete', $certificateTemplate);

        $certificateTemplate->delete();

        return response()->json(['message' => 'Certificate template deleted successfully.']);
    }
}
