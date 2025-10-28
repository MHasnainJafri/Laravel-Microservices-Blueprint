<?php

namespace App\Infrastructure\Http\Controllers;

use App\Application\Auth\Handlers\LoginHandler;
use App\Application\Auth\Handlers\RegisterUserHandler;
use App\Application\Auth\Commands\LoginCommand;
use App\Application\Auth\Commands\RegisterUserCommand;
use App\Application\Auth\Services\AuthService;
use App\Infrastructure\Http\Requests\LoginRequest;
use App\Infrastructure\Http\Requests\RegisterRequest;
use App\Infrastructure\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Enhanced Auth Controller supporting both Sanctum and Passport
 * 
 * Authentication Endpoints:
 * - POST /api/v1/register - Register new user (returns both Sanctum & Passport tokens)
 * - POST /api/v1/login - Login user (returns both Sanctum & Passport tokens)
 * - POST /api/v1/logout - Logout user (revokes all tokens)
 * - POST /api/v1/refresh - Refresh tokens
 * - GET /api/v1/me - Get current user info
 * - POST /api/v1/verify-email/{token} - Verify email address
 * - POST /api/v1/password/reset - Request password reset
 * - POST /api/v1/password/update - Update password
 * 
 * OAuth2 Endpoints (Passport):
 * - GET /oauth/authorize - Authorization endpoint
 * - POST /oauth/token - Token endpoint
 * - POST /oauth/token/refresh - Refresh token endpoint
 * - GET /oauth/clients - List OAuth clients
 * - POST /oauth/clients - Create OAuth client
 * 
 * Service-to-Service Endpoints (Sanctum):
 * - POST /api/v1/service/validate-token - Validate Sanctum token
 * - POST /api/v1/service/generate-token - Generate service token
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly RegisterUserHandler $registerUserHandler,
        private readonly LoginHandler $loginHandler
    ) {}

    /**
     * Register a new user
     * Returns both Sanctum and Passport tokens for different use cases
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $command = new RegisterUserCommand(
                name: $request->validated()['name'],
                email: $request->validated()['email'],
                password: $request->validated()['password']
            );

            $result = $this->registerUserHandler->handle($command);

            return response()->json([
                'message' => 'User registered successfully',
                'user' => new UserResource($result['user']),
                'tokens' => $result['tokens'],
                'authentication_info' => [
                    'sanctum_token' => 'Use for service-to-service communication',
                    'passport_token' => 'Use for OAuth2 flows and external clients',
                    'token_type' => 'Bearer',
                ],
            ], 201);

        } catch (\Exception $e) {
            Log::error('Registration failed', [
                'error' => $e->getMessage(),
                'email' => $request->input('email'),
            ]);

            return response()->json([
                'message' => 'Registration failed',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Login user
     * Returns both Sanctum and Passport tokens
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $command = new LoginCommand(
                email: $request->validated()['email'],
                password: $request->validated()['password']
            );

            $result = $this->loginHandler->handle($command);

            return response()->json([
                'message' => 'Login successful',
                'user' => new UserResource($result['user']),
                'tokens' => $result['tokens'],
                'authentication_info' => [
                    'sanctum_token' => 'Use for service-to-service communication',
                    'passport_token' => 'Use for OAuth2 flows and external clients',
                    'token_type' => 'Bearer',
                ],
            ]);

        } catch (\Exception $e) {
            Log::warning('Login failed', [
                'error' => $e->getMessage(),
                'email' => $request->input('email'),
            ]);

            return response()->json([
                'message' => 'Login failed',
                'error' => 'Invalid credentials',
            ], 401);
        }
    }

    /**
     * Logout user and revoke all tokens
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if ($user) {
                $this->authService->logout($user);
            }

            return response()->json([
                'message' => 'Logout successful',
            ]);

        } catch (\Exception $e) {
            Log::error('Logout failed', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()?->id,
            ]);

            return response()->json([
                'message' => 'Logout failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Refresh tokens
     */
    public function refresh(Request $request): JsonResponse
    {
        try {
            $refreshToken = $request->input('refresh_token');
            
            if (!$refreshToken) {
                return response()->json([
                    'message' => 'Refresh token required',
                ], 400);
            }

            $result = $this->authService->refreshTokens($refreshToken);

            return response()->json([
                'message' => 'Tokens refreshed successfully',
                'tokens' => $result,
            ]);

        } catch (\Exception $e) {
            Log::error('Token refresh failed', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Token refresh failed',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get current user information
     */
    public function me(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'message' => 'Unauthenticated',
                ], 401);
            }

            $userDTO = $this->authService->getUserById($user->id);

            return response()->json([
                'user' => new UserResource($userDTO),
            ]);

        } catch (\Exception $e) {
            Log::error('Get user info failed', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()?->id,
            ]);

            return response()->json([
                'message' => 'Failed to get user information',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verify email address
     */
    public function verifyEmail(Request $request, string $token): JsonResponse
    {
        try {
            $userId = $request->input('user_id');
            
            if (!$userId) {
                return response()->json([
                    'message' => 'User ID required',
                ], 400);
            }

            $this->authService->verifyEmail($userId, $token);

            return response()->json([
                'message' => 'Email verified successfully',
            ]);

        } catch (\Exception $e) {
            Log::error('Email verification failed', [
                'error' => $e->getMessage(),
                'token' => $token,
            ]);

            return response()->json([
                'message' => 'Email verification failed',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Request password reset
     */
    public function requestPasswordReset(Request $request): JsonResponse
    {
        try {
            $email = $request->input('email');
            
            if (!$email) {
                return response()->json([
                    'message' => 'Email required',
                ], 400);
            }

            $this->authService->resetPassword($email);

            return response()->json([
                'message' => 'Password reset email sent',
            ]);

        } catch (\Exception $e) {
            Log::error('Password reset request failed', [
                'error' => $e->getMessage(),
                'email' => $request->input('email'),
            ]);

            return response()->json([
                'message' => 'Password reset request failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update password
     */
    public function updatePassword(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'message' => 'Unauthenticated',
                ], 401);
            }

            $this->authService->updatePassword(
                $user->id,
                $request->input('current_password'),
                $request->input('new_password')
            );

            return response()->json([
                'message' => 'Password updated successfully',
            ]);

        } catch (\Exception $e) {
            Log::error('Password update failed', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()?->id,
            ]);

            return response()->json([
                'message' => 'Password update failed',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Service-to-Service: Validate Sanctum token
     * Used by API Gateway to validate service tokens
     */
    public function validateServiceToken(Request $request): JsonResponse
    {
        try {
            $token = $request->bearerToken();
            
            if (!$token) {
                return response()->json([
                    'valid' => false,
                    'message' => 'Token required',
                ], 400);
            }

            $user = $this->authService->validateSanctumToken($token);

            if (!$user) {
                return response()->json([
                    'valid' => false,
                    'message' => 'Invalid token',
                ], 401);
            }

            return response()->json([
                'valid' => true,
                'user' => new UserResource($user),
            ]);

        } catch (\Exception $e) {
            Log::error('Service token validation failed', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'valid' => false,
                'message' => 'Token validation failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Service-to-Service: Generate service token
     * Used for internal service communication
     */
    public function generateServiceToken(Request $request): JsonResponse
    {
        try {
            $userId = $request->input('user_id');
            
            if (!$userId) {
                return response()->json([
                    'message' => 'User ID required',
                ], 400);
            }

            $user = $this->authService->getUserById($userId);
            $token = $user->createToken('service-token', ['service:access'])->plainTextToken;

            return response()->json([
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => config('auth.tokens.expire_in'),
                'purpose' => 'Service-to-service communication',
            ]);

        } catch (\Exception $e) {
            Log::error('Service token generation failed', [
                'error' => $e->getMessage(),
                'user_id' => $request->input('user_id'),
            ]);

            return response()->json([
                'message' => 'Service token generation failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Health check endpoint
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'healthy',
            'service' => 'auth-service',
            'version' => '1.0.0',
            'authentication_methods' => [
                'sanctum' => 'Service-to-service communication',
                'passport' => 'OAuth2 flows for external clients',
            ],
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Metrics endpoint
     */
    public function metrics(): JsonResponse
    {
        return response()->json([
            'service' => 'auth-service',
            'uptime' => time() - $_SERVER['REQUEST_TIME'],
            'memory_usage' => memory_get_usage(true),
            'memory_peak' => memory_get_peak_usage(true),
            'active_tokens' => \Laravel\Sanctum\PersonalAccessToken::count(),
            'oauth_clients' => \Laravel\Passport\Client::count(),
        ]);
    }
}
