<?php

namespace App\Application\Auth\Handlers;

use App\Application\Auth\Commands\RegisterUserCommand;
use App\Application\Auth\Contracts\UserRepositoryInterface;
use App\Application\Auth\DTOs\UserDTO;
use App\Domain\Auth\Enums\UserRole;
use App\Domain\Auth\Enums\UserStatus;
use App\Domain\Auth\Events\UserRegistered;
use App\Domain\Auth\ValueObjects\Email;
use App\Domain\Auth\ValueObjects\Password;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Hash;

class RegisterUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly Dispatcher $eventDispatcher
    ) {}

    public function handle(RegisterUserCommand $command): UserDTO
    {
        $email = new Email($command->data->email);
        $password = new Password($command->data->password);

        // Check if user already exists
        if ($this->userRepository->existsByEmail($email->value)) {
            throw new \InvalidArgumentException('User with this email already exists');
        }

        // Create user
        $user = $this->userRepository->create([
            'name' => $command->data->name,
            'email' => $email->value,
            'password' => $password->hash(),
            'status' => UserStatus::PENDING_VERIFICATION,
            'role' => UserRole::USER,
        ]);

        // Dispatch event
        $this->eventDispatcher->dispatch(
            new UserRegistered($user, $command->correlationId)
        );

        return UserDTO::fromModel($user);
    }
}
