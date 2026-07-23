<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question_text' => ['required', 'string'],
            'type' => ['required', 'in:multiple_choice,true_false'],
            'options' => ['required', 'array', 'min:2'],
            'options.*' => ['required', 'string'],
            'correct_answer' => ['required', 'string'],
            'points' => ['nullable', 'integer', 'min:1'],
            'order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'question_text.required' => 'نص السؤال مطلوب.',
            'type.required' => 'نوع السؤال مطلوب.',
            'type.in' => 'نوع السؤال يجب أن يكون multiple_choice أو true_false.',
            'options.required' => 'خيارات الإجابة مطلوبة.',
            'options.min' => 'يجب أن يكون هناك خيارين على الأقل.',
            'correct_answer.required' => 'الإجابة الصحيحة مطلوبة.',
        ];
    }
}
