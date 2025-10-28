<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Auth\Contracts\UserRepositoryInterface;
use App\Domain\Auth\Models\User;

class UserRepository implements UserRepositoryInterface
{
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }
    
    public function findById(string $id): ?User
    {
        return User::find($id);
    }
    
    public function create(array $attributes): User
    {
        return User::create($attributes);
    }
    
    public function update(User $user, array $attributes): User
    {
        $user->update($attributes);
        return $user->fresh();
    }
    
    public function delete(User $user): bool
    {
        return $user->delete();
    }
    
    public function existsByEmail(string $email): bool
    {
        return User::where('email', $email)->exists();
    }
}
