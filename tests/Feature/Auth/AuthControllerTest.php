<?php

use App\Domain\Auth\Models\User;

test('user registration endpoint works', function () {
    $response = $this->postJson('/api/v1/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ]);
    
    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'data' => [
                'id',
                'name',
                'email',
                'status',
                'role',
                'created_at',
                'updated_at',
            ],
            'correlation_id',
        ]);
    
    $this->assertDatabaseHas('users', [
        'email' => 'john@example.com',
        'name' => 'John Doe',
    ]);
});

test('user login endpoint works', function () {
    // First create a user
    $user = User::factory()->create([
        'email' => 'john@example.com',
        'password' => bcrypt('StrongPass123!'),
        'status' => 'active',
    ]);
    
    $response = $this->postJson('/api/v1/login', [
        'email' => 'john@example.com',
        'password' => 'StrongPass123!',
    ]);
    
    $response->assertStatus(200)
        ->assertJsonStructure([
            'message',
            'data' => [
                'user' => [
                    'id',
                    'name',
                    'email',
                    'status',
                    'role',
                ],
                'token',
                'token_type',
            ],
            'correlation_id',
        ]);
});

test('user login endpoint validates credentials', function () {
    $response = $this->postJson('/api/v1/login', [
        'email' => 'nonexistent@example.com',
        'password' => 'wrongpassword',
    ]);
    
    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('me endpoint returns authenticated user', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;
    
    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $token,
    ])->getJson('/api/v1/me');
    
    $response->assertStatus(200)
        ->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'email',
                'status',
                'role',
            ],
        ]);
});

test('health endpoint returns service status', function () {
    $response = $this->getJson('/health');
    
    $response->assertStatus(200)
        ->assertJsonStructure([
            'status',
            'service',
            'timestamp',
            'version',
        ]);
});

test('metrics endpoint returns service metrics', function () {
    $response = $this->getJson('/metrics');
    
    $response->assertStatus(200)
        ->assertJsonStructure([
            'service',
            'uptime',
            'memory_usage',
            'memory_peak',
        ]);
});
