<?php

namespace App\Actions\Exam;

use App\Enums\QuestionType;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubmitOnlineExamAttemptAction
{
    /**
     * Start or resume an online exam attempt for a student.
     */
    public function start(OnlineExam $onlineExam, string $studentId): OnlineExamAttempt
    {
        return OnlineExamAttempt::query()->firstOrCreate(
            [
                'online_exam_id' => $onlineExam->id,
                'student_id' => $studentId,
            ],
            [
                'branch_id' => $onlineExam->branch_id,
                'started_at' => now(),
                'status' => 'in_progress',
            ],
        );
    }

    /**
     * Submit and auto-grade an online exam attempt.
     *
     * @param  array<int, array{question_id: string, selected_option_id?: string|null, answer_text?: string|null}>  $submittedAnswers
     */
    public function submit(
        OnlineExam $onlineExam,
        string $studentId,
        array $submittedAnswers,
    ): OnlineExamAttempt {
        return DB::transaction(function () use ($onlineExam, $studentId, $submittedAnswers): OnlineExamAttempt {
            $attempt = $this->start($onlineExam, $studentId);

            $questions = $onlineExam->questions()->with('options')->get()->keyBy('id');
            $totalMarks = (float) $questions->sum('marks');
            $obtainedMarks = 0.0;

            $gradedAnswers = [];

            foreach ($submittedAnswers as $answer) {
                $question = $questions->get($answer['question_id']);

                if (! $question) {
                    continue;
                }

                $isCorrect = false;

                if ($question->type === QuestionType::Mcq && ! empty($answer['selected_option_id'])) {
                    $selectedOption = $question->options->firstWhere('id', $answer['selected_option_id']);
                    $isCorrect = $selectedOption !== null && (bool) $selectedOption->is_correct;
                } elseif (in_array($question->type, [QuestionType::TrueFalse, QuestionType::FillBlank], true)) {
                    $given = Str::lower(trim((string) ($answer['answer_text'] ?? '')));
                    $expected = Str::lower(trim((string) $question->correct_answer));
                    $isCorrect = $given !== '' && $given === $expected;
                }

                $awarded = $isCorrect ? (float) $question->marks : 0.0;
                $obtainedMarks += $awarded;

                $gradedAnswers[] = [
                    'question_id' => $question->id,
                    'selected_option_id' => $answer['selected_option_id'] ?? null,
                    'answer_text' => $answer['answer_text'] ?? null,
                    'is_correct' => $isCorrect,
                    'marks_awarded' => $awarded,
                ];
            }

            $percentage = $totalMarks > 0 ? round(($obtainedMarks / $totalMarks) * 100, 2) : 0.0;
            $isPassed = $percentage >= (float) $onlineExam->pass_percentage;

            $attempt->update([
                'submitted_at' => now(),
                'answers' => $gradedAnswers,
                'total_marks' => $totalMarks,
                'obtained_marks' => $obtainedMarks,
                'percentage' => $percentage,
                'is_passed' => $isPassed,
                'status' => 'submitted',
            ]);

            return $attempt->refresh();
        });
    }
}
