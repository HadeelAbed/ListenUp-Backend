<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'answers.*.selected_answer' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'answers.required' => 'الإجابات مطلوبة.',
            'answers.*.question_id.required' => 'معرف السؤال مطلوب.',
            'answers.*.question_id.exists' => 'السؤال غير موجود.',
            'answers.*.selected_answer.required' => 'الإجابة مطلوبة.',
        ];
    }
}
