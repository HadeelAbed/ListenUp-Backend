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
        $rules = [
            'plan' => ['required', 'in:free,gold,diamond'],
        ];

        if ($this->input('plan') !== 'free') {
            $rules['card'] = ['required', 'array'];
            $rules['card.cardholder_name'] = ['required', 'string', 'max:255'];
            $rules['card.card_number'] = ['required', 'string', 'min:12', 'max:19'];
            $rules['card.expiration_date'] = ['required', 'string'];
            $rules['card.ccv'] = ['required', 'string', 'min:3', 'max:4'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'plan.required' => 'يرجى اختيار خطة الاشتراك.',
            'plan.in' => 'نوع الخطة غير صحيح.',
            'card.required' => 'بيانات البطاقة مطلوبة للخطط المدفوعة.',
            'card.cardholder_name.required' => 'اسم حامل البطاقة مطلوب.',
            'card.card_number.required' => 'رقم البطاقة مطلوب.',
            'card.card_number.min' => 'رقم البطاقة يجب أن يكون 12 رقم على الأقل.',
            'card.expiration_date.required' => 'تاريخ انتهاء الصلاحية مطلوب.',
            'card.ccv.required' => 'رمز CCV مطلوب.',
            'card.ccv.min' => 'رمز CCV يجب أن يكون 3 أرقام على الأقل.',
        ];
    }
}
