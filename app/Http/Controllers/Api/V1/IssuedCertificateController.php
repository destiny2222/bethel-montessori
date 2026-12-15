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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class IssuedCertificateController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', IssuedCertificate::class);

        $query = IssuedCertificate::query()->with(['student', 'template']);

        $user = $request->user();
        if ($user instanceof User && ! $user->hasAnyRole(['super_admin', 'school_admin'])) {
            if ($user->hasRole('student')) {
                $studentIds = Student::withoutGlobalScopes()
                    ->where('user_id', $user->id)
                    ->pluck('id');
                $query->whereIn('student_id', $studentIds);
            } elseif ($user->hasRole('parent')) {
                $guardian = Guardian::withoutGlobalScopes()->where('user_id', $user->id)->first();
                $studentIds = $guardian ? $guardian->students()->withoutGlobalScopes()->pluck('students.id') : collect();
                $query->whereIn('student_id', $studentIds);
            }
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->string('student_id'));
        }

        return IssuedCertificateResource::collection($query->latest()->paginate(25));
    }

    public function store(StoreIssuedCertificateRequest $request, GenerateStudentCertificateAction $action): JsonResponse
    {
        $student = Student::withoutGlobalScopes()->findOrFail($request->string('student_id'));
        $branchId = (string) ($request->input('branch_id') ?? $student->branch_id);

        Gate::authorize('create', [IssuedCertificate::class, $branchId]);

        $certificate = $action->execute([
            ...$request->validated(),
            'branch_id' => $branchId,
        ], $request->user());

        return (new IssuedCertificateResource($certificate))
            ->response()
            ->setStatusCode(201);
    }

    public function show(IssuedCertificate $issuedCertificate): IssuedCertificateResource
    {
        Gate::authorize('view', $issuedCertificate);

        return new IssuedCertificateResource($issuedCertificate->load(['student', 'template']));
    }

    public function destroy(IssuedCertificate $issuedCertificate): JsonResponse
    {
        Gate::authorize('delete', $issuedCertificate);

        $issuedCertificate->delete();

        return response()->json(['message' => 'Issued certificate deleted successfully.']);
    }
}
