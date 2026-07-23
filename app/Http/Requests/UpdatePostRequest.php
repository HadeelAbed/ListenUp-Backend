<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isTeacher();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string|max:5000',
            'type' => 'sometimes|in:announcement,material,discussion',
            'attachment_url' => 'nullable|url',
            'is_published' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'title.max' => 'Title cannot exceed 255 characters',
            'description.max' => 'Description cannot exceed 5000 characters',
            'type.in' => 'Invalid post type',
            'attachment_url.url' => 'Invalid attachment URL',
        ];
    }
}
