<?php

namespace App\Application\Users\Handlers;

use App\Application\Users\Commands\CreateUserCommand;
use App\Application\Users\Contracts\UserRepositoryInterface;
use App\Application\Users\DTOs\UserDTO;
use App\Domain\Users\Events\UserCreated;
use App\Domain\Users\ValueObjects\Bio;
use App\Domain\Users\ValueObjects\UserMetadata;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

class CreateUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {}

    public function handle(CreateUserCommand $command): UserDTO
    {
        Log::info('Creating user', [
            'email' => $command->email,
            'name' => $command->name,
        ]);

        $user = $this->userRepository->create([
            'name' => $command->name,
            'email' => $command->email,
            'bio' => $command->bio ? new Bio($command->bio) : null,
            'metadata' => new UserMetadata($command->metadata),
            'status' => 'active',
        ]);

        // Dispatch domain event
        Event::dispatch(new UserCreated(
            userId: $user->id,
            name: $user->name,
            email: $user->email,
            metadata: $command->metadata
        ));

        // Log activity
        $user->logActivity(
            'profile_created',
            'User profile created',
            ['email' => $command->email]
        );

        Log::info('User created successfully', [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return UserDTO::fromModel($user);
    }
}
