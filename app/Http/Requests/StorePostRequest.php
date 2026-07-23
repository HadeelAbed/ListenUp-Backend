<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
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
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'type' => 'sometimes|in:announcement,material,discussion',
            'attachment_url' => 'nullable|url',
            'is_published' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Post title is required',
            'title.max' => 'Title cannot exceed 255 characters',
            'description.required' => 'Post description is required',
            'description.max' => 'Description cannot exceed 5000 characters',
            'type.in' => 'Invalid post type',
            'attachment_url.url' => 'Invalid attachment URL',
        ];
    }
}
