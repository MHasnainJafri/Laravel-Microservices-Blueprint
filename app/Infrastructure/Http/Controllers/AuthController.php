<?php

namespace App\Infrastructure\Http\Controllers;

use App\Application\Auth\DTOs\LoginDTO;
use App\Application\Auth\DTOs\RegisterDTO;
use App\Application\Auth\Services\AuthService;
use App\Infrastructure\Http\Requests\LoginRequest;
use App\Infrastructure\Http\Requests\RegisterRequest;
use App\Infrastructure\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $correlationId = $this->authService->generateCorrelationId();
        
        $registerDTO = RegisterDTO::from($request->validated());
        $user = $this->authService->register($registerDTO, $correlationId);

        return response()->json([
            'message' => 'User registered successfully',
            'data' => new UserResource($user),
            'correlation_id' => $correlationId,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $key = 'login:' . $request->ip();
        
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => ["Too many login attempts. Please try again in {$seconds} seconds."],
            ]);
        }

        RateLimiter::hit($key, 60);

        try {
            $correlationId = $this->authService->generateCorrelationId();
            
            $loginDTO = LoginDTO::from($request->validated());
            $result = $this->authService->login(
                $loginDTO,
                $request->ip(),
                $request->userAgent(),
                $correlationId
            );

            RateLimiter::clear($key);

            return response()->json([
                'message' => 'Login successful',
                'data' => $result,
                'correlation_id' => $correlationId,
            ]);
        } catch (\Exception $e) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json([
            'message' => 'Logout successful',
        ]);
    }

    public function refresh(Request $request): JsonResponse
    {
        $token = $this->authService->refreshToken($request->user());

        return response()->json([
            'message' => 'Token refreshed successfully',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->authService->getCurrentUser($request->user());

        return response()->json([
            'data' => new UserResource($user),
        ]);
    }

    public function verifyEmail(Request $request, string $token): JsonResponse
    {
        // This would typically involve token validation
        // For now, we'll assume the token is valid and get the user
        $user = $request->user();
        
        if (!$user) {
            return response()->json(['message' => 'Invalid verification token'], 400);
        }

        $user = $this->authService->verifyEmail($user);

        return response()->json([
            'message' => 'Email verified successfully',
            'data' => new UserResource($user),
        ]);
    }
}
