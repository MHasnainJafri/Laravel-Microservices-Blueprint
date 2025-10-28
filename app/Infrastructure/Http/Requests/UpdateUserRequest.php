<?php

namespace App\Infrastructure\Http\Requests;

use App\Application\Users\DTOs\UserSearchDTO;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|max:255',
            'bio' => 'sometimes|nullable|string|max:500',
            'metadata' => 'sometimes|array',
            'metadata.*' => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'name.string' => 'Name must be a string',
            'name.max' => 'Name cannot exceed 255 characters',
            'bio.max' => 'Bio cannot exceed 500 characters',
        ];
    }
}
