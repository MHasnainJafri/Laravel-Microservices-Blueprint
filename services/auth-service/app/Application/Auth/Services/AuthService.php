<?php

namespace App\Application\Auth\Services;

use App\Application\Auth\Contracts\UserRepositoryInterface;
use App\Application\Auth\DTOs\UserDTO;
use App\Domain\Auth\Enums\UserStatus;
use App\Domain\Auth\Exceptions\InvalidCredentialsException;
use App\Domain\Auth\Exceptions\UserNotFoundException;
use App\Domain\Auth\ValueObjects\Email;
use App\Domain\Auth\ValueObjects\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Laravel\Passport\Passport;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Enhanced Auth Service supporting both Sanctum and Passport
 * 
 * Authentication Strategy:
 * - Laravel Sanctum: For stateless API tokens between Gateway and Services
 * - Laravel Passport: For OAuth2 flows (Authorization Code, Client Credentials, etc.)
 * - JWT Tokens: For user authentication and authorization
 */
class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {}

    /**
     * Register a new user and return both Sanctum and Passport tokens
     */
    public function register(array $data): array
    {
        Log::info('User registration initiated', [
            'email' => $data['email'],
            'name' => $data['name'],
        ]);

        // Validate email format
        $email = new Email($data['email']);
        $password = new Password($data['password']);

        // Check if user already exists
        if ($this->userRepository->findByEmail($email->value)) {
            throw new \InvalidArgumentException('User with this email already exists');
        }

        // Create user
        $user = $this->userRepository->create([
            'name' => $data['name'],
            'email' => $email->value,
            'password' => $password->getHashedValue(),
            'status' => UserStatus::ACTIVE,
        ]);

        // Generate tokens
        $tokens = $this->generateTokens($user);

        Log::info('User registered successfully', [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return [
            'user' => UserDTO::fromModel($user),
            'tokens' => $tokens,
        ];
    }

    /**
     * Login user and return tokens
     */
    public function login(array $credentials): array
    {
        Log::info('User login attempt', [
            'email' => $credentials['email'],
        ]);

        $user = $this->userRepository->findByEmail($credentials['email']);
        
        if (!$user) {
            throw new InvalidCredentialsException('Invalid credentials');
        }

        if (!$user->status->canLogin()) {
            throw new InvalidCredentialsException('Account is not active');
        }

        if (!Hash::check($credentials['password'], $user->password)) {
            throw new InvalidCredentialsException('Invalid credentials');
        }

        // Update last login
        $this->userRepository->update($user, [
            'last_login_at' => now(),
        ]);

        // Generate tokens
        $tokens = $this->generateTokens($user);

        Log::info('User logged in successfully', [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return [
            'user' => UserDTO::fromModel($user),
            'tokens' => $tokens,
        ];
    }

    /**
     * Generate both Sanctum and Passport tokens
     */
    private function generateTokens($user): array
    {
        // Sanctum token for service-to-service communication
        $sanctumToken = $user->createToken('api-token', ['*'])->plainTextToken;

        // Passport token for OAuth2 flows
        $passportToken = $user->createToken('oauth-token')->accessToken;

        return [
            'sanctum_token' => $sanctumToken,
            'passport_token' => $passportToken,
            'token_type' => 'Bearer',
            'expires_in' => config('passport.tokensExpireIn', 3600),
        ];
    }

    /**
     * Validate Sanctum token (used by Gateway for service-to-service auth)
     */
    public function validateSanctumToken(string $token): ?UserDTO
    {
        $personalAccessToken = PersonalAccessToken::findToken($token);
        
        if (!$personalAccessToken) {
            return null;
        }

        $user = $personalAccessToken->tokenable;
        
        if (!$user || !$user->status->canLogin()) {
            return null;
        }

        return UserDTO::fromModel($user);
    }

    /**
     * Validate Passport token (used for OAuth2 flows)
     */
    public function validatePassportToken(string $token): ?UserDTO
    {
        try {
            $accessToken = \Laravel\Passport\Token::where('id', $token)->first();
            
            if (!$accessToken || $accessToken->revoked) {
                return null;
            }

            $user = $accessToken->user;
            
            if (!$user || !$user->status->canLogin()) {
                return null;
            }

            return UserDTO::fromModel($user);
        } catch (\Exception $e) {
            Log::warning('Passport token validation failed', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Refresh tokens
     */
    public function refreshTokens(string $refreshToken): array
    {
        // Implementation for token refresh
        // This would typically involve validating the refresh token
        // and issuing new access tokens
        
        throw new \Exception('Token refresh not implemented yet');
    }

    /**
     * Logout user and revoke tokens
     */
    public function logout($user): void
    {
        Log::info('User logout', [
            'user_id' => $user->id,
        ]);

        // Revoke Sanctum tokens
        $user->tokens()->delete();

        // Revoke Passport tokens
        $user->tokens()->update(['revoked' => true]);
    }

    /**
     * Get user by ID
     */
    public function getUserById(string $userId): UserDTO
    {
        $user = $this->userRepository->findById($userId);
        
        if (!$user) {
            throw new UserNotFoundException($userId);
        }

        return UserDTO::fromModel($user);
    }

    /**
     * Verify email address
     */
    public function verifyEmail(string $userId, string $token): bool
    {
        $user = $this->userRepository->findById($userId);
        
        if (!$user) {
            throw new UserNotFoundException($userId);
        }

        // Verify the token (implementation depends on your verification strategy)
        // For now, just mark as verified
        $this->userRepository->update($user, [
            'email_verified_at' => now(),
        ]);

        Log::info('Email verified', [
            'user_id' => $userId,
        ]);

        return true;
    }

    /**
     * Reset password
     */
    public function resetPassword(string $email): void
    {
        $user = $this->userRepository->findByEmail($email);
        
        if (!$user) {
            // Don't reveal if user exists
            return;
        }

        // Generate reset token and send email
        // Implementation would involve creating a password reset token
        // and sending an email with reset link
        
        Log::info('Password reset initiated', [
            'user_id' => $user->id,
            'email' => $email,
        ]);
    }

    /**
     * Update password
     */
    public function updatePassword(string $userId, string $currentPassword, string $newPassword): void
    {
        $user = $this->userRepository->findById($userId);
        
        if (!$user) {
            throw new UserNotFoundException($userId);
        }

        if (!Hash::check($currentPassword, $user->password)) {
            throw new InvalidCredentialsException('Current password is incorrect');
        }

        $password = new Password($newPassword);
        
        $this->userRepository->update($user, [
            'password' => $password->getHashedValue(),
        ]);

        Log::info('Password updated', [
            'user_id' => $userId,
        ]);
    }
}
