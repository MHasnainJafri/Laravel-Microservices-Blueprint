<?php

namespace App\Application\Users\Handlers;

use App\Application\Users\Commands\FollowUserCommand;
use App\Application\Users\Contracts\UserRepositoryInterface;
use App\Application\Users\DTOs\UserDTO;
use App\Domain\Users\Events\UserFollowed;
use App\Domain\Users\Exceptions\UserNotFoundException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

class FollowUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {}

    public function handle(FollowUserCommand $command): UserDTO
    {
        $follower = $this->userRepository->findById($command->followerId);
        $following = $this->userRepository->findById($command->followingId);

        if (!$follower) {
            throw new UserNotFoundException($command->followerId);
        }

        if (!$following) {
            throw new UserNotFoundException($command->followingId);
        }

        Log::info('Following user', [
            'follower_id' => $command->followerId,
            'following_id' => $command->followingId,
        ]);

        $this->userRepository->follow($command->followerId, $command->followingId);

        // Dispatch domain event
        Event::dispatch(new UserFollowed(
            followerId: $command->followerId,
            followingId: $command->followingId,
            metadata: $command->metadata
        ));

        // Log activity for both users
        $follower->logActivity(
            'followed_user',
            "Started following {$following->name}",
            ['following_id' => $command->followingId]
        );

        $following->logActivity(
            'user_followed',
            "{$follower->name} started following you",
            ['follower_id' => $command->followerId]
        );

        Log::info('User followed successfully', [
            'follower_id' => $command->followerId,
            'following_id' => $command->followingId,
        ]);

        return UserDTO::fromModel($follower);
    }
}
