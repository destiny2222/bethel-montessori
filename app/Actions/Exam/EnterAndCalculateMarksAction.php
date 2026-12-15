<?php

namespace App\Actions\Exam;

use App\Models\Exam;
use App\Models\GradeScale;
use App\Models\Mark;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EnterAndCalculateMarksAction
{
    /**
     * Enter or update marks for a batch of students and compute total score and grade.
     *
     * @param  array<int, array{student_id: string, ca_score?: float|int, exam_score?: float|int, is_absent?: bool, remark?: string|null}>  $records
     * @return Collection<int, Mark>
     */
    public function enterMarks(
        Exam $exam,
        string $classModelId,
        ?string $sectionId,
        string $subjectId,
        array $records,
        ?string $enteredBy = null,
    ): Collection {
        return DB::transaction(function () use (
            $exam,
            $classModelId,
            $sectionId,
            $subjectId,
            $records,
            $enteredBy,
        ): Collection {
            $exam->loadMissing('examType');
            $rules = $exam->calculation_rules
                ?? $exam->examType?->calculation_rules
                ?? ['mode' => 'sum'];

            $savedIds = [];

            foreach ($records as $record) {
                $isAbsent = (bool) ($record['is_absent'] ?? false);
                $caScore = $isAbsent ? 0.0 : (float) ($record['ca_score'] ?? 0);
                $examScore = $isAbsent ? 0.0 : (float) ($record['exam_score'] ?? 0);

                $totalScore = $isAbsent ? 0.0 : $this->calculateTotalScore($caScore, $examScore, $rules);
                $gradeScale = $isAbsent ? null : GradeScale::resolveForScore($exam->branch_id, $totalScore);

                $mark = Mark::query()->updateOrCreate(
                    [
                        'exam_id' => $exam->id,
                        'subject_id' => $subjectId,
                        'student_id' => $record['student_id'],
                    ],
                    [
                        'branch_id' => $exam->branch_id,
                        'academic_session_id' => $exam->academic_session_id,
                        'class_model_id' => $classModelId,
                        'section_id' => $sectionId,
                        'ca_score' => $caScore,
                        'exam_score' => $examScore,
                        'total_score' => $totalScore,
                        'grade' => $isAbsent ? 'ABS' : $gradeScale?->grade,
                        'remark' => $record['remark'] ?? ($isAbsent ? 'Absent' : $gradeScale?->remark),
                        'is_absent' => $isAbsent,
                        'entered_by' => $enteredBy,
                    ],
                );

                $savedIds[] = $mark->id;

                AuditLogService::record(
                    action: 'mark.entered',
                    auditable: $mark,
                    newValues: [
                        'ca_score' => $caScore,
                        'exam_score' => $examScore,
                        'total_score' => $totalScore,
                        'grade' => $mark->grade,
                    ],
                    branchId: $exam->branch_id,
                );
            }

            return Mark::query()
                ->with(['student', 'subject'])
                ->whereIn('id', $savedIds)
                ->get();
        });
    }

    /**
     * Calculate the total score according to the exam or exam_type calculation rules.
     *
     * @param  array<string, mixed>  $rules
     */
    public function calculateTotalScore(float $caScore, float $examScore, array $rules): float
    {
        $mode = $rules['mode'] ?? 'sum';

        if ($mode === 'weighted') {
            $caWeight = (float) ($rules['ca_weight'] ?? 0.4);
            $examWeight = (float) ($rules['exam_weight'] ?? 0.6);

            return round(($caScore * $caWeight) + ($examScore * $examWeight), 2);
        }

        if ($mode === 'average') {
            return round(($caScore + $examScore) / 2, 2);
        }

        if ($mode === 'best_of') {
            return round(max($caScore, $examScore), 2);
        }

        return round($caScore + $examScore, 2);
    }
}
