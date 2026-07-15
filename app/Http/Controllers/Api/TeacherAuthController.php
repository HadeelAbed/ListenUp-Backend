<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterTeacherRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Auth\AccountService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TeacherAuthController extends Controller
{
    public function __construct(
        private readonly AccountService $accountService,
    ) {}

    public function register(RegisterTeacherRequest $request)
    {
        $validated = $request->validated();

        $account = $this->accountService->createTeacher(
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
        );

        $token = $this->accountService->issueToken($account['user'], 'teacher-auth-token');

        return response()->json([
            'message' => 'تم إنشاء الحساب بنجاح، يرجى إكمال الاشتراك.',
            'user' => new UserResource($account['user']),
            'teacher_profile_id' => $account['teacher_profile']->id,
            'token' => $token,
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])
            ->where('role', 'teacher')
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['بيانات الدخول غير صحيحة.'],
            ]);
        }

        $token = $this->accountService->issueToken($user, 'teacher-auth-token');

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'user' => new UserResource($user),
            'token' => $token,
        ]);
    }
}
