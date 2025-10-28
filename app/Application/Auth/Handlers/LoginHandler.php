<?php

namespace App\Application\Auth\Handlers;

use App\Application\Auth\Commands\LoginCommand;
use App\Application\Auth\Contracts\UserRepositoryInterface;
use App\Application\Auth\DTOs\UserDTO;
use App\Domain\Auth\Events\UserLoggedIn;
use App\Domain\Auth\Exceptions\InvalidCredentialsException;
use App\Domain\Auth\ValueObjects\Email;
use App\Domain\Auth\ValueObjects\Password;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Hash;

class LoginHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly Dispatcher $eventDispatcher
    ) {}

    public function handle(LoginCommand $command): array
    {
        $email = new Email($command->data->email);
        $password = new Password($command->data->password);

        $user = $this->userRepository->findByEmail($email->value);

        if (!$user || !$password->verify($user->password)) {
            throw new InvalidCredentialsException();
        }

        if (!$user->canLogin()) {
            throw new InvalidCredentialsException('Account is not active');
        }

        // Update last login
        $user->updateLastLogin();

        // Create token
        $token = $user->createToken($command->data->device_name ?? 'default')->plainTextToken;

        // Dispatch event
        $this->eventDispatcher->dispatch(
            new UserLoggedIn($user, $command->ipAddress, $command->userAgent, $command->correlationId)
        );

        return [
            'user' => UserDTO::fromModel($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ];
    }
}
