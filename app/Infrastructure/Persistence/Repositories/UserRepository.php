<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Users\Contracts\UserRepositoryInterface;
use App\Application\Users\DTOs\UserSearchDTO;
use App\Domain\Users\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\QueryBuilder;

class UserRepository implements UserRepositoryInterface
{
    public function findById(string $id): ?User
    {
        return User::find($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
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

    public function search(UserSearchDTO $searchDTO): LengthAwarePaginator
    {
        $query = User::query();

        // Apply search query
        if ($searchDTO->hasSearchQuery()) {
            $query->where(function (Builder $q) use ($searchDTO) {
                $q->where('name', 'ilike', "%{$searchDTO->query}%")
                  ->orWhere('email', 'ilike', "%{$searchDTO->query}%")
                  ->orWhere('bio', 'ilike', "%{$searchDTO->query}%");
            });
        }

        // Apply status filter
        if ($searchDTO->status) {
            $query->where('status', $searchDTO->status);
        }

        // Apply additional filters
        foreach ($searchDTO->filters as $key => $value) {
            $query->where($key, $value);
        }

        // Apply sorting
        $query->orderBy($searchDTO->sortBy, $searchDTO->sortDirection);

        return $query->paginate($searchDTO->perPage, ['*'], 'page', $searchDTO->page);
    }

    public function getFollowers(string $userId, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return User::whereHas('following', function (Builder $query) use ($userId) {
            $query->where('following_id', $userId);
        })
        ->with(['avatar'])
        ->paginate($perPage, ['*'], 'page', $page);
    }

    public function getFollowing(string $userId, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return User::whereHas('followers', function (Builder $query) use ($userId) {
            $query->where('follower_id', $userId);
        })
        ->with(['avatar'])
        ->paginate($perPage, ['*'], 'page', $page);
    }

    public function isFollowing(string $followerId, string $followingId): bool
    {
        return User::whereHas('following', function (Builder $query) use ($followingId) {
            $query->where('following_id', $followingId);
        })
        ->where('id', $followerId)
        ->exists();
    }

    public function follow(string $followerId, string $followingId): void
    {
        User::find($followerId)->following()->create([
            'following_id' => $followingId,
        ]);
    }

    public function unfollow(string $followerId, string $followingId): void
    {
        User::find($followerId)->following()
            ->where('following_id', $followingId)
            ->delete();
    }

    public function getFollowersCount(string $userId): int
    {
        return User::find($userId)->followers()->count();
    }

    public function getFollowingCount(string $userId): int
    {
        return User::find($userId)->following()->count();
    }
}