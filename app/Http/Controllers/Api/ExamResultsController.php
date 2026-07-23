<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamResultsController extends Controller
{
    public function index(Exam $exam, Request $request): JsonResponse
    {
        $teacher = $request->user();

        if ($exam->teacher_id !== $teacher->id) {
            return response()->json(['message' => 'ليس لديك صلاحية لعرض نتائج هذا الامتحان.'], 403);
        }

        $results = $exam->attempts()
            ->with(['student:id,name,email', 'answers.question:id,question_text,correct_answer,points'])
            ->whereNotNull('completed_at')
            ->get()
            ->map(function ($attempt) {
                $totalPoints = $attempt->answers->sum('question.points');
                $earnedPoints = $attempt->answers->where('is_correct', true)->sum('question.points');

                return [
                    'id' => $attempt->id,
                    'student' => $attempt->student,
                    'score' => $attempt->score,
                    'total_points' => $totalPoints,
                    'earned_points' => $earnedPoints,
                    'percentage' => $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 1) : 0,
                    'started_at' => $attempt->started_at,
                    'completed_at' => $attempt->completed_at,
                    'answers_count' => $attempt->answers->count(),
                ];
            });

        return response()->json([
            'success' => true,
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'questions_count' => $exam->questions()->count(),
            ],
            'results' => $results,
        ]);
    }
}
