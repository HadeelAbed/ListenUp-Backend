<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubscribeTeacherRequest;
use App\Models\Subscription;

class SubscriptionController extends Controller
{
    private const PLAN_PRICES = [
        'free' => 0.00,
        'gold' => 9.99,
        'diamond' => 12.99,
    ];

    public function store(SubscribeTeacherRequest $request)
    {
        $validated = $request->validated();
        $teacherProfile = $request->user()->teacherProfile;

        $subscription = Subscription::create([
            'teacher_profile_id' => $teacherProfile->id,
            'plan' => $validated['plan'],
            'price' => self::PLAN_PRICES[$validated['plan']],
            'status' => $validated['plan'] === 'free' ? 'active' : 'pending',
            'payment_reference' => $validated['payment_reference'] ?? null,
            'started_at' => $validated['plan'] === 'free' ? now() : null,
        ]);

        return response()->json([
            'message' => 'تم تسجيل الاشتراك بنجاح.',
            'subscription' => $subscription,
        ], 201);
    }
}