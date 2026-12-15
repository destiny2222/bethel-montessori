<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Exam\EnterAndCalculateMarksAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\StoreMarksRequest;
use App\Http\Resources\MarkResource;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\GradeScale;
use App\Models\Mark;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MarkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Mark::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Mark::query()->with(['student', 'subject'])->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($user instanceof User && $user->hasRole('parent') && ! $user->hasAnyRole(['super_admin', 'school_admin', 'teacher', 'accountant'])) {
            $query->whereHas('student.guardians', fn ($q) => $q->where('guardians.user_id', $user->id));
        } elseif ($user instanceof User && $user->hasRole('student') && ! $user->hasAnyRole(['super_admin', 'school_admin', 'teacher', 'accountant'])) {
            $query->whereHas('student', fn ($q) => $q->where('students.user_id', $user->id));
        }

        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->string('exam_id')->toString());
        }

        if ($request->filled('class_model_id')) {
            $query->where('class_model_id', $request->string('class_model_id')->toString());
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->string('subject_id')->toString());
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->string('student_id')->toString());
        }

        $perPage = min(max($request->integer('per_page', 50), 1), 100);
        $marks = $query->orderByDesc('total_score')->paginate($perPage);

        return $this->successResponse(
            MarkResource::collection($marks),
            'Marks retrieved successfully.',
        );
    }

    public function store(
        StoreMarksRequest $request,
        EnterAndCalculateMarksAction $action,
    ): JsonResponse {
        $exam = Exam::query()->findOrFail($request->validated('exam_id'));

        $marks = $action->enterMarks(
            $exam,
            $request->string('class_model_id')->toString(),
            $request->input('section_id'),
            $request->string('subject_id')->toString(),
            $request->validated('records'),
            $request->user()?->id,
        );

        return $this->successResponse(
            MarkResource::collection($marks),
            'Marks entered and calculated successfully.',
            201,
        );
    }

    public function update(
        Request $request,
        Mark $mark,
        EnterAndCalculateMarksAction $action,
    ): JsonResponse {
        Gate::authorize('update', $mark);

        $validated = $request->validate([
            'ca_score' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'exam_score' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'is_absent' => ['sometimes', 'boolean'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        $exam = $mark->exam()->with('examType')->firstOrFail();
        $rules = $exam->calculation_rules
            ?? $exam->examType?->calculation_rules
            ?? ['mode' => 'sum'];

        $isAbsent = (bool) ($validated['is_absent'] ?? $mark->is_absent);
        $caScore = $isAbsent ? 0.0 : (float) ($validated['ca_score'] ?? $mark->ca_score);
        $examScore = $isAbsent ? 0.0 : (float) ($validated['exam_score'] ?? $mark->exam_score);
        $totalScore = $isAbsent ? 0.0 : $action->calculateTotalScore($caScore, $examScore, $rules);
        $gradeScale = $isAbsent ? null : GradeScale::resolveForScore($mark->branch_id, $totalScore);

        $mark->update([
            'ca_score' => $caScore,
            'exam_score' => $examScore,
            'total_score' => $totalScore,
            'grade' => $isAbsent ? 'ABS' : $gradeScale?->grade,
            'remark' => $validated['remark'] ?? ($isAbsent ? 'Absent' : $gradeScale?->remark),
            'is_absent' => $isAbsent,
            'entered_by' => $request->user()?->id,
        ]);

        return $this->successResponse(
            new MarkResource($mark->refresh()->load(['student', 'subject'])),
            'Mark updated successfully.',
        );
    }
}
