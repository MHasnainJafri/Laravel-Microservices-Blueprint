<?php

namespace App\Application\Users\Handlers;

use App\Application\Users\Commands\UpdateUserCommand;
use App\Application\Users\Contracts\UserRepositoryInterface;
use App\Application\Users\DTOs\UserDTO;
use App\Domain\Users\Events\UserUpdated;
use App\Domain\Users\Exceptions\UserNotFoundException;
use App\Domain\Users\ValueObjects\Bio;
use App\Domain\Users\ValueObjects\UserMetadata;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

class UpdateUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {}

    public function handle(UpdateUserCommand $command): UserDTO
    {
        $user = $this->userRepository->findById($command->userId);
        
        if (!$user) {
            throw new UserNotFoundException($command->userId);
        }

        Log::info('Updating user', [
            'user_id' => $command->userId,
            'changes' => array_filter([
                'name' => $command->name,
                'bio' => $command->bio,
                'metadata' => $command->metadata,
            ]),
        ]);

        $changes = [];
        $attributes = [];

        if ($command->name !== null) {
            $attributes['name'] = $command->name;
            $changes['name'] = $command->name;
        }

        if ($command->bio !== null) {
            $attributes['bio'] = new Bio($command->bio);
            $changes['bio'] = $command->bio;
        }

        if (!empty($command->metadata)) {
            $attributes['metadata'] = new UserMetadata($command->metadata);
            $changes['metadata'] = $command->metadata;
        }

        if (!empty($attributes)) {
            $user = $this->userRepository->update($user, $attributes);

            // Dispatch domain event
            Event::dispatch(new UserUpdated(
                userId: $user->id,
                changes: $changes,
                metadata: $command->metadata
            ));

            // Log activity
            $user->logActivity(
                'profile_updated',
                'User profile updated',
                ['changes' => $changes]
            );
        }

        Log::info('User updated successfully', [
            'user_id' => $user->id,
            'changes' => $changes,
        ]);

        return UserDTO::fromModel($user);
    }
}
