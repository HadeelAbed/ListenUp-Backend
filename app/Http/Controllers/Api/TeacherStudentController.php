<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeacherCreateStudentRequest;
use App\Http\Resources\StudentProfileResource;
use App\Http\Resources\UserResource;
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
            ->studentsCreated()
            ->with('user')
            ->latest()
            ->get();

        return response()->json([
            'students' => StudentProfileResource::collection($students),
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
        );

        return response()->json([
            'message' => 'تم إضافة الطالب بنجاح.',
            'user' => new UserResource($account['user']),
            'student_profile_id' => $account['student_profile']->id,
            'temporary_password' => isset($validated['password']) ? null : $generatedPassword,
        ], 201);
    }
}
