<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Certificate\GenerateStudentCertificateAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Certificate\StoreIssuedCertificateRequest;
use App\Http\Resources\IssuedCertificateResource;
use App\Models\Guardian;
use App\Models\IssuedCertificate;
use App\Models\Student;
use App\Models\User;
use App\Services\DocumentPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class IssuedCertificateController extends Controller
{
    /**
     * Display a paginated listing of issued certificates visible to the user.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', IssuedCertificate::class);

        $query = IssuedCertificate::query()
            ->accessibleBy($request->user())
            ->with(['student', 'template']);

        $user = $request->user();
        if ($user instanceof User && ! $user->hasAnyRole(['super_admin', 'school_admin'])) {
            if ($user->hasRole('student')) {
                $studentIds = Student::query()
                    ->where('user_id', $user->id)
                    ->pluck('id');
                $query->whereIn('student_id', $studentIds);
            } elseif ($user->hasRole('parent')) {
                $guardian = Guardian::query()->where('user_id', $user->id)->first();
                $studentIds = $guardian ? $guardian->students()->pluck('students.id') : collect();
                $query->whereIn('student_id', $studentIds);
            }
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->string('student_id'));
        }

        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        return $this->successResponse(
            IssuedCertificateResource::collection($query->latest()->paginate($perPage)),
            'Issued certificates retrieved successfully.',
        );
    }

    /**
     * Issue a new certificate to a student.
     */
    public function store(StoreIssuedCertificateRequest $request, GenerateStudentCertificateAction $action): JsonResponse
    {
        $student = Student::query()->findOrFail($request->string('student_id'));
        $branchId = (string) ($request->input('branch_id') ?? $student->branch_id);

        Gate::authorize('create', [IssuedCertificate::class, $branchId]);

        $certificate = $action->execute([
            ...$request->validated(),
            'branch_id' => $branchId,
        ], $request->user());

        return $this->successResponse(
            new IssuedCertificateResource($certificate),
            'Certificate issued successfully.',
            201,
        );
    }

    /**
     * Display the specified issued certificate.
     */
    public function show(IssuedCertificate $issuedCertificate): JsonResponse
    {
        Gate::authorize('view', $issuedCertificate);

        return $this->successResponse(
            new IssuedCertificateResource($issuedCertificate->load(['student', 'template'])),
            'Issued certificate retrieved successfully.',
        );
    }

    /**
     * Remove the specified issued certificate.
     */
    public function destroy(IssuedCertificate $issuedCertificate): JsonResponse
    {
        Gate::authorize('delete', $issuedCertificate);

        $issuedCertificate->delete();

        return $this->successResponse(null, 'Issued certificate deleted successfully.');
    }

    /**
     * Download the certificate as a PDF.
     */
    public function pdf(IssuedCertificate $issuedCertificate, DocumentPdfService $pdfService): Response
    {
        Gate::authorize('view', $issuedCertificate);

        return $pdfService->certificate($issuedCertificate)->download($pdfService->filename($issuedCertificate->certificate_number));
    }
}
