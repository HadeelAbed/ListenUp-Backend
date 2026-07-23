<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Question;
use App\Http\Requests\StoreQuestionRequest;
use Illuminate\Http\JsonResponse;

class QuestionController extends Controller
{
    public function index(Exam $exam): JsonResponse
    {
        $questions = $exam->questions()->get(['id', 'question_text', 'type', 'options', 'points', 'order']);

        return response()->json([
            'success' => true,
            'questions' => $questions,
        ]);
    }

    public function store(Exam $exam, StoreQuestionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $maxOrder = $exam->questions()->max('order') ?? 0;
        $validated['order'] = $validated['order'] ?? ($maxOrder + 1);

        $question = $exam->questions()->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'تم إضافة السؤال بنجاح.',
            'question' => $question,
        ], 201);
    }

    public function show(Exam $exam, Question $question): JsonResponse
    {
        if ($question->exam_id !== $exam->id) {
            return response()->json(['message' => 'السؤال لا ينتمي لهذا الامتحان.'], 404);
        }

        return response()->json([
            'success' => true,
            'question' => $question,
        ]);
    }

    public function update(Exam $exam, Question $question, StoreQuestionRequest $request): JsonResponse
    {
        if ($question->exam_id !== $exam->id) {
            return response()->json(['message' => 'السؤال لا ينتمي لهذا الامتحان.'], 404);
        }

        $question->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث السؤال بنجاح.',
            'question' => $question,
        ]);
    }

    public function destroy(Exam $exam, Question $question): JsonResponse
    {
        if ($question->exam_id !== $exam->id) {
            return response()->json(['message' => 'السؤال لا ينتمي لهذا الامتحان.'], 404);
        }

        $question->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف السؤال بنجاح.',
        ]);
    }
}
