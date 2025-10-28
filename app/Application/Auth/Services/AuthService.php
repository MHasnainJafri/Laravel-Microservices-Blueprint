<?php

namespace App\Application\Auth\Services;

use App\Application\Auth\Commands\LoginCommand;
use App\Application\Auth\Commands\RegisterUserCommand;
use App\Application\Auth\DTOs\LoginDTO;
use App\Application\Auth\DTOs\RegisterDTO;
use App\Application\Auth\DTOs\UserDTO;
use App\Application\Auth\Handlers\LoginHandler;
use App\Application\Auth\Handlers\RegisterUserHandler;
use App\Application\Auth\Contracts\UserRepositoryInterface;
use App\Domain\Auth\Models\User;
use Illuminate\Support\Str;

class AuthService
{
    public function __construct(
        private readonly RegisterUserHandler $registerHandler,
        private readonly LoginHandler $loginHandler,
        private readonly UserRepositoryInterface $userRepository
    ) {}

    public function register(RegisterDTO $data, ?string $correlationId = null): UserDTO
    {
        $command = new RegisterUserCommand($data, $correlationId);
        return $this->registerHandler->handle($command);
    }

    public function login(LoginDTO $data, string $ipAddress, string $userAgent, ?string $correlationId = null): array
    {
        $command = new LoginCommand($data, $ipAddress, $userAgent, $correlationId);
        return $this->loginHandler->handle($command);
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }

    public function refreshToken(User $user, string $deviceName = 'default'): string
    {
        $user->currentAccessToken()?->delete();
        return $user->createToken($deviceName)->plainTextToken;
    }

    public function getCurrentUser(User $user): UserDTO
    {
        return UserDTO::fromModel($user);
    }

    public function verifyEmail(User $user): UserDTO
    {
        $user->verifyEmail();
        return UserDTO::fromModel($user);
    }

    public function generateCorrelationId(): string
    {
        return Str::uuid()->toString();
    }
}
