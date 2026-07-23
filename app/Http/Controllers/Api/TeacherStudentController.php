<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeacherCreateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Services\Auth\AccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TeacherStudentController extends Controller
{
    public function __construct(
        private readonly AccountService $accountService,
    ) {}

    public function index(Request $request)
    {
        $students = $request->user()
            ->students()
            ->latest()
            ->get();

        return response()->json([
            'students' => StudentResource::collection($students),
        ]);
    }

    public function store(TeacherCreateStudentRequest $request)
    {
        $validated = $request->validated();
        $generatedPassword = $validated['password'] ?? Str::password(12);

        $account = $this->accountService->createStudent(
            name: $validated['name'],
            email: $validated['email'],
            password: $generatedPassword,
            createdByTeacherId: $request->user()->id,
            accountType: 'teacher_created',
        );

        $student = $account['student'];

        return response()->json([
            'message' => 'تم إضافة الطالب بنجاح.',
            'student' => new StudentResource($student),
            'temporary_password' => isset($validated['password']) ? null : $generatedPassword,
        ], 201);
    }
}
