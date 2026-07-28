<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentMethodController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $paymentMethods = $teacher->paymentMethods()
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'payment_methods' => $paymentMethods,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'card_number' => ['required', 'string', 'min:12', 'max:19'],
            'cardholder_name' => ['required', 'string', 'max:255'],
            'expiration_date' => ['required', 'string', 'regex:/^\d{2}\/\d{2,4}$/'],
            'ccv' => ['required', 'string', 'min:3', 'max:4'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $teacher = $request->user();
        $cardLastFour = substr($validated['card_number'], -4);

        $paymentMethod = $this->subscriptionService->savePaymentMethod(
            teacher: $teacher,
            cardDetails: [
                'card_number' => $validated['card_number'],
                'cardholder_name' => $validated['cardholder_name'],
                'expiration_date' => $validated['expiration_date'],
            ],
            cardLastFour: $cardLastFour,
        );

        if (isset($validated['is_default']) && $validated['is_default']) {
            $this->setDefault($teacher, $paymentMethod->id);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ البطاقة بنجاح.',
            'payment_method' => $paymentMethod,
        ], 201);
    }

    public function show(Request $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $teacher = $request->user();

        if ($paymentMethod->teacher_id !== $teacher->id) {
            return response()->json(['message' => 'طريقة الدفع غير موجودة.'], 404);
        }

        return response()->json([
            'success' => true,
            'payment_method' => $paymentMethod,
        ]);
    }

    public function destroy(Request $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $teacher = $request->user();

        if ($paymentMethod->teacher_id !== $teacher->id) {
            return response()->json(['message' => 'طريقة الدفع غير موجودة.'], 404);
        }

        $wasDefault = $paymentMethod->is_default;
        $paymentMethod->delete();

        if ($wasDefault) {
            $firstMethod = $teacher->paymentMethods()->first();
            if ($firstMethod) {
                $firstMethod->update(['is_default' => true]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'تم حذف البطاقة بنجاح.',
        ]);
    }

    public function setDefault(Request $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $teacher = $request->user();

        if ($paymentMethod->teacher_id !== $teacher->id) {
            return response()->json(['message' => 'طريقة الدفع غير موجودة.'], 404);
        }

        $teacher->paymentMethods()->update(['is_default' => false]);
        $paymentMethod->update(['is_default' => true]);

        return response()->json([
            'success' => true,
            'message' => 'تم تعيين البطاقة كافتراضية.',
            'payment_method' => $paymentMethod,
        ]);
    }
}
