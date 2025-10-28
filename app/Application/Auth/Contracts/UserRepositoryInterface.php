<?php

namespace App\Application\Auth\Contracts;

use App\Domain\Auth\Models\User;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;
    
    public function findById(string $id): ?User;
    
    public function create(array $attributes): User;
    
    public function update(User $user, array $attributes): User;
    
    public function delete(User $user): bool;
    
    public function existsByEmail(string $email): bool;
}
