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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class StudentIdCardController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', StudentIdCard::class);

        $query = StudentIdCard::query()->with(['student', 'academicSession']);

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

        return StudentIdCardResource::collection($query->latest()->paginate(25));
    }

    public function store(StoreStudentIdCardRequest $request, GenerateStudentIdCardAction $action): JsonResponse
    {
        $student = Student::withoutGlobalScopes()->findOrFail($request->string('student_id'));
        $branchId = (string) ($request->input('branch_id') ?? $student->branch_id);

        Gate::authorize('create', [StudentIdCard::class, $branchId]);

        $idCard = $action->execute([
            ...$request->validated(),
            'branch_id' => $branchId,
        ], $request->user());

        return (new StudentIdCardResource($idCard))
            ->response()
            ->setStatusCode(201);
    }

    public function show(StudentIdCard $studentIdCard): StudentIdCardResource
    {
        Gate::authorize('view', $studentIdCard);

        return new StudentIdCardResource($studentIdCard->load(['student', 'academicSession']));
    }

    public function destroy(StudentIdCard $studentIdCard): JsonResponse
    {
        Gate::authorize('delete', $studentIdCard);

        $studentIdCard->delete();

        return response()->json(['message' => 'Student ID card deleted successfully.']);
    }
}
