<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Certificate\GenerateStudentIdCardAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Certificate\StoreStudentIdCardRequest;
use App\Http\Resources\StudentIdCardResource;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\StudentIdCard;
use App\Models\User;
use App\Services\DocumentPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StudentIdCardController extends Controller
{
    /**
     * Display a paginated listing of student ID cards visible to the user.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', StudentIdCard::class);

        $query = StudentIdCard::query()
            ->accessibleBy($request->user())
            ->with(['student', 'academicSession']);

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
            StudentIdCardResource::collection($query->latest()->paginate($perPage)),
            'Student ID cards retrieved successfully.',
        );
    }

    /**
     * Generate a new student ID card.
     */
    public function store(StoreStudentIdCardRequest $request, GenerateStudentIdCardAction $action): JsonResponse
    {
        $student = Student::query()->findOrFail($request->string('student_id'));
        $branchId = (string) ($request->input('branch_id') ?? $student->branch_id);

        Gate::authorize('create', [StudentIdCard::class, $branchId]);

        $idCard = $action->execute([
            ...$request->validated(),
            'branch_id' => $branchId,
        ], $request->user());

        return $this->successResponse(
            new StudentIdCardResource($idCard),
            'Student ID card created successfully.',
            201,
        );
    }

    /**
     * Display the specified student ID card.
     */
    public function show(StudentIdCard $studentIdCard): JsonResponse
    {
        Gate::authorize('view', $studentIdCard);

        return $this->successResponse(
            new StudentIdCardResource($studentIdCard->load(['student', 'academicSession'])),
            'Student ID card retrieved successfully.',
        );
    }

    /**
     * Remove the specified student ID card.
     */
    public function destroy(StudentIdCard $studentIdCard): JsonResponse
    {
        Gate::authorize('delete', $studentIdCard);

        $studentIdCard->delete();

        return $this->successResponse(null, 'Student ID card deleted successfully.');
    }

    /**
     * Download the ID card as a PDF.
     */
    public function pdf(StudentIdCard $studentIdCard, DocumentPdfService $pdfService): Response
    {
        Gate::authorize('view', $studentIdCard);

        return $pdfService->idCard($studentIdCard)->download($pdfService->filename($studentIdCard->card_number));
    }
}
