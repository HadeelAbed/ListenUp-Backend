<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MockPaymentController extends Controller
{
    public function charge(Request $request)
    {
        $validated = $request->validate([
            'cardholder_name' => ['required', 'string'],
            'card_number' => ['required', 'string', 'min:12', 'max:19'],
            'expiration_date' => ['required', 'string'],
            'ccv' => ['required', 'string', 'min:3', 'max:4'],
            'amount' => ['required', 'numeric'],
        ]);

        // محاكاة نجاح الدفع 90% من الوقت (عشان نختبر حالة الفشل كمان)
        $isSuccessful = rand(1, 10) <= 9;

        if (! $isSuccessful) {
            return response()->json([
                'success' => false,
                'message' => 'فشلت عملية الدفع (محاكاة).',
            ], 402);
        }

        return response()->json([
            'success' => true,
            'payment_reference' => 'mock_' . Str::uuid(),
            'message' => 'تمت عملية الدفع بنجاح (محاكاة).',
        ]);
    }
}