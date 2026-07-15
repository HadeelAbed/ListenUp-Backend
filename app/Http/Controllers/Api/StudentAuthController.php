<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\LoginWithExamCodeRequest;
use App\Http\Requests\RegisterStudentRequest;
use App\Http\Resources\UserResource;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Services\Auth\AccountService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StudentAuthController extends Controller
{
    public function __construct(
        private readonly AccountService $accountService,
    ) {}

    public function register(RegisterStudentRequest $request)
    {
        $validated = $request->validated();

        $account = $this->accountService->createStudent(
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
        );

        $token = $this->accountService->issueToken($account['user'], 'student-auth-token');

        return response()->json([
            'message' => 'تم إنشاء حساب الطالب بنجاح.',
            'user' => new UserResource($account['user']),
            'student_profile_id' => $account['student_profile']->id,
            'token' => $token,
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])
            ->where('role', 'student')
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['بيانات الدخول غير صحيحة.'],
            ]);
        }

        $token = $this->accountService->issueToken($user, 'student-auth-token');

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'user' => new UserResource($user),
            'token' => $token,
        ]);
    }

    public function loginWithExamCode(LoginWithExamCodeRequest $request)
    {
        $validated = $request->validated();

        $exam = Exam::where('exam_code', strtoupper($validated['exam_code']))->first();

        if (! $exam || ! $exam->isAccessible()) {
            throw ValidationException::withMessages([
                'exam_code' => ['كود الامتحان غير صالح أو منتهي الصلاحية.'],
            ]);
        }

        $account = $this->accountService->createGuestStudentForExam($validated['name']);

        $attempt = ExamAttempt::firstOrCreate(
            [
                'exam_id' => $exam->id,
                'student_profile_id' => $account['student_profile']->id,
            ],
            [
                'started_at' => now(),
            ],
        );

        $token = $this->accountService->issueToken($account['user'], 'student-exam-token');

        return response()->json([
            'message' => 'تم الدخول إلى الامتحان بنجاح.',
            'user' => new UserResource($account['user']),
            'student_profile_id' => $account['student_profile']->id,
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'exam_code' => $exam->exam_code,
            ],
            'exam_attempt_id' => $attempt->id,
            'token' => $token,
        ]);
    }
}
