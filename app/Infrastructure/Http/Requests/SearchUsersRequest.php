<?php

namespace App\Infrastructure\Http\Requests;

use App\Application\Users\DTOs\UserSearchDTO;
use Illuminate\Foundation\Http\FormRequest;

class SearchUsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:255',
            'query' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:active,inactive,suspended,pending_verification',
            'sort_by' => 'nullable|string|in:name,email,created_at,updated_at',
            'sort_direction' => 'nullable|string|in:asc,desc',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
            'filters' => 'nullable|array',
        ];
    }

    public function toSearchDTO(): UserSearchDTO
    {
        return UserSearchDTO::fromArray($this->validated());
    }
}
