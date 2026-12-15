<?php

namespace App\Http\Resources;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Question
 */
class QuestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'class_model_id' => $this->class_model_id,
            'subject_id' => $this->subject_id,
            'type' => $this->type?->value ?? $this->type,
            'question_text' => $this->question_text,
            'marks' => (float) $this->marks,
            'correct_answer' => $this->correct_answer,
            'explanation' => $this->explanation,
            'options' => $this->whenLoaded('options', fn () => $this->options->map(fn ($option) => [
                'id' => $option->id,
                'option_text' => $option->option_text,
                'is_correct' => (bool) $option->is_correct,
            ])->values()->all()),
        ];
    }
}
