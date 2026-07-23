<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubscribeTeacherRequest;
use App\Http\Resources\SubscriptionResource;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
    ) {}

    public function store(SubscribeTeacherRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $teacher = $request->user();

        $result = $this->subscriptionService->subscribe(
            teacher: $teacher,
            plan: $validated['plan'],
            cardDetails: $validated['card'] ?? null,
        );

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'subscription' => new SubscriptionResource($result['subscription']),
        ], 201);
    }

    public function current(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $subscription = $this->subscriptionService->getCurrentSubscription($teacher);

        if (! $subscription) {
            return response()->json([
                'success' => true,
                'subscription' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'subscription' => new SubscriptionResource($subscription),
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $result = $this->subscriptionService->cancel($teacher);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'subscription' => new SubscriptionResource($result['subscription']),
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $subscriptions = $this->subscriptionService->getHistory($teacher);

        return response()->json([
            'success' => true,
            'subscriptions' => SubscriptionResource::collection($subscriptions),
        ]);
    }

    public function payments(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $payments = $teacher->payments()->latest()->get();

        return response()->json([
            'success' => true,
            'payments' => $payments,
        ]);
    }
}
