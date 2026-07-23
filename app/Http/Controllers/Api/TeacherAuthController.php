<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterTeacherRequest;
use App\Http\Resources\AccountResource;
use App\Models\Teacher;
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

        $teacher = $account['teacher'];
        $subscription = $teacher->subscriptions()->latest()->first() ?? $teacher->subscriptions()->create([
            'plan' => 'free',
            'price' => 0.00,
            'status' => 'active',
            'started_at' => now(),
        ]);

        return response()->json([
            'message' => 'تم إنشاء الحساب بنجاح، يرجى إكمال الاشتراك.',
            'teacher' => new AccountResource($teacher),
            'subscription' => [
                'id' => $subscription->id,
                'plan' => $subscription->plan,
                'price' => (float) $subscription->price,
                'status' => $subscription->status,
                'started_at' => $subscription->started_at?->toISOString(),
            ],
            'token' => $token,
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $validated = $request->validated();

        $teacher = Teacher::where('email', $validated['email'])->first();

        if (! $teacher || ! Hash::check($validated['password'], $teacher->password)) {
            throw ValidationException::withMessages([
                'email' => ['بيانات الدخول غير صحيحة.'],
            ]);
        }

        $token = $this->accountService->issueToken($teacher, 'teacher-auth-token');

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'teacher' => new AccountResource($teacher),
            'token' => $token,
        ]);
    }
}
