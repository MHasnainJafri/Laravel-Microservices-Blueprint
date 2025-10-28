<?php

namespace App\Infrastructure\Http\Resources;

use App\Application\Auth\DTOs\UserDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function __construct(UserDTO $resource)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'email' => $this->resource->email,
            'status' => $this->resource->status,
            'role' => $this->resource->role,
            'email_verified_at' => $this->resource->email_verified_at,
            'last_login_at' => $this->resource->last_login_at,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
        ];
    }
}
