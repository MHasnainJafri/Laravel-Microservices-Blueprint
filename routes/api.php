<?php

use App\Infrastructure\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| User Service API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for the User Service.
|
*/

// Health check and metrics
Route::get('/health', [UserController::class, 'health']);
Route::get('/metrics', [UserController::class, 'metrics']);

// Public routes
Route::get('/users', [UserController::class, 'index']);
Route::get('/users/{id}', [UserController::class, 'show']);
Route::get('/users/{id}/followers', [UserController::class, 'followers']);
Route::get('/users/{id}/following', [UserController::class, 'following']);

// Protected routes (require authentication)
Route::middleware(['auth:sanctum'])->group(function () {
    // User management
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{id}', [UserController::class, 'update']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);
    
    // Avatar management
    Route::post('/users/{id}/avatar', [UserController::class, 'uploadAvatar']);
    
    // Follow/Unfollow
    Route::post('/users/{id}/follow', [UserController::class, 'follow']);
    Route::delete('/users/{id}/follow', [UserController::class, 'unfollow']);
});