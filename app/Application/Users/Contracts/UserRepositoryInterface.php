<?php

namespace App\Application\Users\Contracts;

use App\Application\Users\DTOs\UserSearchDTO;
use App\Domain\Users\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    public function findById(string $id): ?User;
    
    public function findByEmail(string $email): ?User;
    
    public function create(array $attributes): User;
    
    public function update(User $user, array $attributes): User;
    
    public function delete(User $user): bool;
    
    public function search(UserSearchDTO $searchDTO): LengthAwarePaginator;
    
    public function getFollowers(string $userId, int $page = 1, int $perPage = 15): LengthAwarePaginator;
    
    public function getFollowing(string $userId, int $page = 1, int $perPage = 15): LengthAwarePaginator;
    
    public function isFollowing(string $followerId, string $followingId): bool;
    
    public function follow(string $followerId, string $followingId): void;
    
    public function unfollow(string $followerId, string $followingId): void;
    
    public function getFollowersCount(string $userId): int;
    
    public function getFollowingCount(string $userId): int;
}
