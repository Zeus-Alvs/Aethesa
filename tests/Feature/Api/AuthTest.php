<?php

use App\Models\User;

it('registers a new user and issues a Sanctum bearer token', function (): void {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Maria Silva',
        'email' => 'maria@aethesa.com',
        'password' => 'Senha@123',
        'password_confirmation' => 'Senha@123',
    ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'token_type',
            'access_token',
            'user' => ['id', 'name', 'email', 'created_at'],
        ])
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'maria@aethesa.com');

    $this->assertDatabaseHas('users', ['email' => 'maria@aethesa.com']);
});

it('rejects weak passwords on registration', function (): void {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Maria Silva',
        'email' => 'maria@aethesa.com',
        'password' => 'simples',
        'password_confirmation' => 'simples',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});

it('logs in with valid credentials and rejects invalid ones', function (): void {
    $user = User::factory()->create([
        'email' => 'zeus@aethesa.com',
        'password' => 'Aethesa@123',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Errada@123',
    ])->assertUnauthorized();

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Aethesa@123',
        'device_name' => 'postman',
    ]);

    $response->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonStructure(['access_token']);
});

it('returns authenticated user and revokes token on logout', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('test-suite')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);

    $this->withToken($token)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});

it('blocks unauthenticated access to protected endpoints', function (): void {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->getJson('/api/v1/cart')->assertUnauthorized();
    $this->postJson('/api/v1/orders')->assertUnauthorized();
});
