<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExamRequest;
use App\Http\Requests\UpdateExamRequest;
use App\Http\Resources\ExamResource;
use App\Models\Exam;
use App\Services\Exam\ExamService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class TeacherExamController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly ExamService $examService,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Exam::class);

        $exams = $this->examService->listForTeacher(
            teacher: $request->user(),
            status: $request->query('status'),
        );

        return ExamResource::collection($exams);
    }

    public function store(StoreExamRequest $request)
    {
        $this->authorize('create', Exam::class);

        $exam = $this->examService->createDraft(
            teacher: $request->user(),
            data: $request->validated(),
        );

        return response()->json([
            'message' => 'تم إنشاء الامتحان كمسودة.',
            'exam' => new ExamResource($exam),
        ], 201);
    }

    public function show(Exam $exam)
    {
        $this->authorize('view', $exam);

        $exam->loadCount('attempts');

        return response()->json([
            'exam' => new ExamResource($exam),
        ]);
    }

    public function update(UpdateExamRequest $request, Exam $exam)
    {
        $this->authorize('update', $exam);

        $exam = $this->examService->update($exam, $request->validated());

        return response()->json([
            'message' => 'تم حفظ الامتحان بنجاح.',
            'exam' => new ExamResource($exam),
        ]);
    }

    public function destroy(Exam $exam)
    {
        $this->authorize('delete', $exam);

        $exam->delete();

        return response()->json([
            'message' => 'تم حذف المسودة بنجاح.',
        ]);
    }

    public function generateCode(Exam $exam)
    {
        $this->authorize('generateCode', $exam);

        $exam = $this->examService->generateCode($exam);

        return response()->json([
            'message' => 'تم توليد كود الامتحان بنجاح.',
            'exam' => new ExamResource($exam),
        ]);
    }

    public function saveAndGenerateCode(UpdateExamRequest $request, Exam $exam)
    {
        $this->authorize('update', $exam);
        $this->authorize('generateCode', $exam);

        $exam = $this->examService->saveAndGenerateCode($exam, $request->validated());

        return response()->json([
            'message' => 'تم حفظ الامتحان وتوليد الكود بنجاح.',
            'exam' => new ExamResource($exam),
        ]);
    }

    public function activate(Exam $exam)
    {
        $this->authorize('activate', $exam);

        $exam = $this->examService->activate($exam);

        return response()->json([
            'message' => 'تم تفعيل الامتحان بنجاح.',
            'exam' => new ExamResource($exam),
        ]);
    }

    public function close(Exam $exam)
    {
        $this->authorize('close', $exam);

        $exam = $this->examService->close($exam);

        return response()->json([
            'message' => 'تم إغلاق الامتحان بنجاح.',
            'exam' => new ExamResource($exam),
        ]);
    }
}
