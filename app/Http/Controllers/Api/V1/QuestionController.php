<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\StoreQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Models\Admin;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class QuestionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Question::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Question::query()->with('options')->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('class_model_id')) {
            $query->where('class_model_id', $request->string('class_model_id')->toString());
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->string('subject_id')->toString());
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $questions = $query->latest()->paginate($perPage);

        return $this->successResponse(
            QuestionResource::collection($questions),
            'Questions retrieved successfully.',
        );
    }

    public function store(StoreQuestionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $options = Arr::pull($validated, 'options', []);

        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;
        $validated['created_by'] = $request->user()?->id;

        $question = DB::transaction(function () use ($validated, $options): Question {
            $question = Question::query()->create($validated);

            foreach ($options ?? [] as $option) {
                $question->options()->create([
                    'option_text' => $option['option_text'],
                    'is_correct' => (bool) ($option['is_correct'] ?? false),
                ]);
            }

            return $question->load('options');
        });

        return $this->successResponse(
            new QuestionResource($question),
            'Question created successfully.',
            201,
        );
    }

    public function show(Question $question): JsonResponse
    {
        Gate::authorize('view', $question);

        return $this->successResponse(
            new QuestionResource($question->load('options')),
            'Question retrieved successfully.',
        );
    }

    public function destroy(Question $question): JsonResponse
    {
        Gate::authorize('delete', $question);

        $question->delete();

        return $this->successResponse(null, 'Question deleted successfully.');
    }
}
