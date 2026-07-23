<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Teacher;
use App\Services\Payment\PaymentGatewayInterface;

class SubscriptionService
{
    private const PLAN_PRICES = [
        'free' => 0.00,
        'gold' => 9.99,
        'diamond' => 12.99,
    ];

    private const PLAN_DURATIONS = [
        'free' => null,
        'gold' => 30,
        'diamond' => 30,
    ];

    public function __construct(
        private readonly PaymentGatewayInterface $paymentGateway,
    ) {}

    public function subscribe(Teacher $teacher, string $plan, ?array $cardDetails = null): array
    {
        $currentSubscription = $teacher->activeSubscription;

        if ($currentSubscription && $currentSubscription->plan !== 'free') {
            return [
                'success' => false,
                'message' => 'لديك اشتراك فعال بالفعل.',
            ];
        }

        $price = self::PLAN_PRICES[$plan];

        if ($price > 0 && ! $cardDetails) {
            return [
                'success' => false,
                'message' => 'بيانات البطاقة مطلوبة للخطط المدفوعة.',
            ];
        }

        if ($price > 0) {
            $paymentResult = $this->paymentGateway->charge([
                'cardholder_name' => $cardDetails['cardholder_name'],
                'card_number' => $cardDetails['card_number'],
                'expiration_date' => $cardDetails['expiration_date'],
                'ccv' => $cardDetails['ccv'],
                'amount' => $price,
            ]);

            $cardLastFour = substr($cardDetails['card_number'], -4);

            if (! $paymentResult['success']) {
                Payment::create([
                    'teacher_id' => $teacher->id,
                    'amount' => $price,
                    'status' => 'failed',
                    'card_last_four' => $cardLastFour,
                    'failure_reason' => $paymentResult['message'],
                    'gateway_response' => $paymentResult,
                ]);

                return [
                    'success' => false,
                    'message' => $paymentResult['message'],
                ];
            }

            $paymentReference = $paymentResult['payment_reference'];
        } else {
            $paymentReference = null;
            $cardLastFour = null;
        }

        if ($currentSubscription && $currentSubscription->plan === 'free') {
            $currentSubscription->update([
                'status' => 'expired',
                'expires_at' => now(),
            ]);
        }

        $subscription = $this->createSubscription(
            teacher: $teacher,
            plan: $plan,
            price: $price,
            status: 'active',
            paymentReference: $paymentReference,
        );

        if ($price > 0) {
            Payment::create([
                'teacher_id' => $teacher->id,
                'subscription_id' => $subscription->id,
                'amount' => $price,
                'status' => 'success',
                'payment_reference' => $paymentReference,
                'card_last_four' => $cardLastFour,
                'gateway_response' => $paymentResult,
            ]);
        }

        return [
            'success' => true,
            'message' => 'تم تفعيل الاشتراك بنجاح.',
            'subscription' => $subscription,
        ];
    }

    public function getCurrentSubscription(Teacher $teacher): ?Subscription
    {
        return $teacher->activeSubscription()
            ->with('teacher')
            ->first()
            ?? $teacher->subscriptions()
                ->latest()
                ->first();
    }

    public function cancel(Teacher $teacher): array
    {
        $subscription = $teacher->activeSubscription;

        if (! $subscription) {
            return [
                'success' => false,
                'message' => 'لا يوجد اشتراك فعال للإلغاء.',
            ];
        }

        $subscription->update([
            'status' => 'cancelled',
            'expires_at' => now(),
        ]);

        $this->assignFreePlan($teacher);

        return [
            'success' => true,
            'message' => 'تم إلغاء الاشتراك بنجاح.',
            'subscription' => $teacher->activeSubscription,
        ];
    }

    public function getHistory(Teacher $teacher)
    {
        return $teacher->subscriptions()
            ->latest()
            ->get();
    }

    public function checkAndExpireSubscriptions(): int
    {
        return Subscription::where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
    }

    private function createSubscription(
        Teacher $teacher,
        string $plan,
        float $price,
        string $status,
        ?string $paymentReference,
    ): Subscription {
        $durationDays = self::PLAN_DURATIONS[$plan];

        return Subscription::create([
            'teacher_id' => $teacher->id,
            'plan' => $plan,
            'price' => $price,
            'status' => $status,
            'payment_reference' => $paymentReference,
            'started_at' => now(),
            'expires_at' => $durationDays ? now()->addDays($durationDays) : null,
        ]);
    }

    private function assignFreePlan(Teacher $teacher): void
    {
        Subscription::create([
            'teacher_id' => $teacher->id,
            'plan' => 'free',
            'price' => 0.00,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => null,
        ]);
    }
}
