<?php

namespace App\Services\Payment;

use Illuminate\Support\Str;

class MockPaymentGateway implements PaymentGatewayInterface
{
    /**
     * Charge a payment amount.
     *
     * @param array $details
     * @return array
     */
    public function charge(array $details): array
    {
        // محاكاة نجاح الدفع 90% من الوقت
        $isSuccessful = rand(1, 10) <= 9;

        if (! $isSuccessful) {
            return [
                'success' => false,
                'message' => 'فشلت عملية الدفع (محاكاة).',
            ];
        }

        return [
            'success' => true,
            'payment_reference' => 'mock_' . Str::uuid(),
            'message' => 'تمت عملية الدفع بنجاح (محاكاة).',
        ];
    }
}
