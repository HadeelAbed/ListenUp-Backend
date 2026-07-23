<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentResultsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $student = $request->user();

        $results = ExamAttempt::where('student_id', $student->id)
            ->whereNotNull('completed_at')
            ->with(['exam:id,title', 'answers.question:id,question_text,correct_answer,points'])
            ->orderBy('completed_at', 'desc')
            ->get()
            ->map(function ($attempt) {
                $totalPoints = $attempt->answers->sum('question.points');
                $earnedPoints = $attempt->answers->where('is_correct', true)->sum('question.points');

                return [
                    'id' => $attempt->id,
                    'exam' => $attempt->exam,
                    'score' => $attempt->score,
                    'total_points' => $totalPoints,
                    'earned_points' => $earnedPoints,
                    'percentage' => $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 1) : 0,
                    'started_at' => $attempt->started_at,
                    'completed_at' => $attempt->completed_at,
                ];
            });

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }

    public function show(ExamAttempt $attempt, Request $request): JsonResponse
    {
        $student = $request->user();

        if ($attempt->student_id !== $student->id) {
            return response()->json(['message' => 'ليس لديك صلاحية لعرض هذه النتيجة.'], 403);
        }

        if (! $attempt->completed_at) {
            return response()->json(['message' => 'هذا الامتحان لم يكتمل بعد.'], 422);
        }

        $attempt->load(['exam:id,title', 'answers.question:id,question_text,type,options,correct_answer,points']);

        $totalPoints = $attempt->answers->sum('question.points');
        $earnedPoints = $attempt->answers->where('is_correct', true)->sum('question.points');

        return response()->json([
            'success' => true,
            'result' => [
                'id' => $attempt->id,
                'exam' => $attempt->exam,
                'score' => $attempt->score,
                'total_points' => $totalPoints,
                'earned_points' => $earnedPoints,
                'percentage' => $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 1) : 0,
                'started_at' => $attempt->started_at,
                'completed_at' => $attempt->completed_at,
                'answers' => $attempt->answers->map(function ($answer) {
                    return [
                        'question_id' => $answer->question_id,
                        'question_text' => $answer->question->question_text,
                        'type' => $answer->question->type,
                        'options' => $answer->question->options,
                        'selected_answer' => $answer->selected_answer,
                        'correct_answer' => $answer->question->correct_answer,
                        'is_correct' => $answer->is_correct,
                        'points' => $answer->question->points,
                    ];
                }),
            ],
        ]);
    }
}
