<?php

namespace App\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // 5MB max
            'metadata' => 'nullable|array',
        ];
    }

    public function messages(): array
    {
        return [
            'avatar.required' => 'Avatar file is required',
            'avatar.image' => 'Avatar must be an image',
            'avatar.mimes' => 'Avatar must be a JPEG, PNG, JPG, GIF, or WebP file',
            'avatar.max' => 'Avatar file size cannot exceed 5MB',
        ];
    }
}
