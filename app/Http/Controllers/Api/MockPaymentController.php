<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MockPaymentController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayInterface $paymentGateway,
    ) {}

    public function charge(Request $request)
    {
        $validated = $request->validate([
            'cardholder_name' => ['required', 'string'],
            'card_number' => ['required', 'string', 'min:12', 'max:19'],
            'expiration_date' => ['required', 'string'],
            'ccv' => ['required', 'string', 'min:3', 'max:4'],
            'amount' => ['required', 'numeric'],
        ]);

        $result = $this->paymentGateway->charge($validated);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 402);
        }

        return response()->json([
            'success' => true,
            'payment_reference' => $result['payment_reference'],
            'message' => $result['message'],
        ]);
    }
}