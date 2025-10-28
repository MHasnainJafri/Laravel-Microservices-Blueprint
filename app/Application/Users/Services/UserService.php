<?php

namespace App\Application\Users\Services;

use App\Application\Users\Contracts\UserRepositoryInterface;
use App\Application\Users\DTOs\UserDTO;
use App\Application\Users\DTOs\UserSearchDTO;
use App\Domain\Users\Exceptions\UserNotFoundException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {}

    public function getUserById(string $userId): UserDTO
    {
        $user = $this->userRepository->findById($userId);
        
        if (!$user) {
            throw new UserNotFoundException($userId);
        }

        return UserDTO::fromModel($user);
    }

    public function getUserByEmail(string $email): UserDTO
    {
        $user = $this->userRepository->findByEmail($email);
        
        if (!$user) {
            throw new UserNotFoundException($email);
        }

        return UserDTO::fromModel($user);
    }

    public function searchUsers(UserSearchDTO $searchDTO): LengthAwarePaginator
    {
        return $this->userRepository->search($searchDTO);
    }

    public function getFollowers(string $userId, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return $this->userRepository->getFollowers($userId, $page, $perPage);
    }

    public function getFollowing(string $userId, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return $this->userRepository->getFollowing($userId, $page, $perPage);
    }

    public function isFollowing(string $followerId, string $followingId): bool
    {
        return $this->userRepository->isFollowing($followerId, $followingId);
    }

    public function followUser(string $followerId, string $followingId): void
    {
        $this->userRepository->follow($followerId, $followingId);
    }

    public function unfollowUser(string $followerId, string $followingId): void
    {
        $this->userRepository->unfollow($followerId, $followingId);
    }

    public function getFollowersCount(string $userId): int
    {
        return $this->userRepository->getFollowersCount($userId);
    }

    public function getFollowingCount(string $userId): int
    {
        return $this->userRepository->getFollowingCount($userId);
    }
}
