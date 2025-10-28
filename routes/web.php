<?php

use App\Http\Controllers\GatewayController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Gateway Routes
|--------------------------------------------------------------------------
|
| The API Gateway routes handle all incoming requests and route them to
| the appropriate microservices.
|
*/

// Health check endpoint
Route::get('/health', [GatewayController::class, 'health']);

// Metrics endpoint for Prometheus
Route::get('/metrics', [GatewayController::class, 'metrics']);

// Stats endpoint for monitoring
Route::get('/stats', [GatewayController::class, 'stats']);

// CORS preflight requests
Route::options('/{any}', function () {
    return response('', 200)
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, X-Correlation-ID')
        ->header('Access-Control-Max-Age', '86400');
})->where('any', '.*');

// Proxy all API requests to microservices
Route::any('/api/v1/{service}/{path?}', [GatewayController::class, 'proxy'])
    ->where('service', 'auth|user|order|payment|notification')
    ->where('path', '.*')
    ->middleware([
        'correlation-id',
        'logging',
        'rate-limit',
        'circuit-breaker',
    ]);

// Catch-all route for unmatched requests
Route::any('/{any}', function () {
    return response()->json([
        'error' => 'Not Found',
        'message' => 'The requested resource was not found',
    ], 404);
})->where('any', '.*');