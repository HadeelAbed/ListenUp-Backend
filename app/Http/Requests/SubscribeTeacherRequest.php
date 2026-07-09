<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubscribeTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan' => ['required', 'in:free,gold,diamond'],
            'payment_reference' => ['required_unless:plan,free', 'string', 'nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'plan.in' => 'نوع الخطة غير صحيح.',
            'payment_reference.required_unless' => 'مرجع الدفع مطلوب للخطط المدفوعة.',
        ];
    }
}