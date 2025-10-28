<?php

namespace App\Infrastructure\Http\Requests;

use App\Application\Users\DTOs\UserSearchDTO;
use Illuminate\Foundation\Http\FormRequest;

class CreateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'bio' => 'nullable|string|max:500',
            'metadata' => 'nullable|array',
            'metadata.*' => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Name is required',
            'email.required' => 'Email is required',
            'email.email' => 'Email must be a valid email address',
            'email.unique' => 'Email is already registered',
            'bio.max' => 'Bio cannot exceed 500 characters',
        ];
    }
}
