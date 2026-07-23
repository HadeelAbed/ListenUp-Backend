<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitExamRequest;
use App\Models\Exam;
use App\Models\ExamAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentExamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $student = $request->user();

        $exams = Exam::where('status', 'active')
            ->where(function ($query) use ($student) {
                if ($student->created_by_teacher_id) {
                    $query->where('teacher_id', $student->created_by_teacher_id);
                }
            })
            ->withCount('attempts')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $exams,
        ]);
    }

    public function show(Exam $exam, Request $request): JsonResponse
    {
        if (! $exam->isAccessible()) {
            return response()->json(['message' => 'هذا الامتحان غير متاح حالياً.'], 403);
        }

        $student = $request->user();
        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->whereNull('completed_at')
            ->first();

        if (! $attempt) {
            $attempt = ExamAttempt::create([
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'started_at' => now(),
            ]);
        }

        $questions = $exam->questions()
            ->select(['id', 'question_text', 'type', 'options', 'points', 'order'])
            ->orderBy('order')
            ->get();

        return response()->json([
            'success' => true,
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'expires_at' => $exam->expires_at,
            ],
            'attempt' => [
                'id' => $attempt->id,
                'started_at' => $attempt->started_at,
            ],
            'questions' => $questions,
        ]);
    }

    public function submit(Exam $exam, SubmitExamRequest $request): JsonResponse
    {
        if (! $exam->isAccessible()) {
            return response()->json(['message' => 'هذا الامتحان غير متاح حالياً.'], 403);
        }

        $student = $request->user();
        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->whereNull('completed_at')
            ->first();

        if (! $attempt) {
            return response()->json(['message' => 'لم تبدأ هذا الامتحان بعد.'], 422);
        }

        $validated = $request->validated();
        $questions = $exam->questions()->get()->keyBy('id');
        $score = 0;

        foreach ($validated['answers'] as $answerData) {
            $question = $questions[$answerData['question_id']] ?? null;

            if (! $question) {
                continue;
            }

            $isCorrect = $answerData['selected_answer'] === $question->correct_answer;

            if ($isCorrect) {
                $score += $question->points;
            }

            $attempt->answers()->create([
                'question_id' => $question->id,
                'selected_answer' => $answerData['selected_answer'],
                'is_correct' => $isCorrect,
            ]);
        }

        $totalPoints = $questions->sum('points');

        $attempt->update([
            'score' => $score,
            'completed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل إجاباتك بنجاح.',
            'result' => [
                'attempt_id' => $attempt->id,
                'score' => $score,
                'total_points' => $totalPoints,
                'percentage' => $totalPoints > 0 ? round(($score / $totalPoints) * 100, 1) : 0,
                'completed_at' => $attempt->completed_at,
            ],
        ]);
    }
}
