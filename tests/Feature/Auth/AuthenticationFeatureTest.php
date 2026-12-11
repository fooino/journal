<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\UserSeeder;

it('the login screen can be rendered without registration links', function (): void {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Welcome back.')
        ->assertDontSee('Sign up')
        ->assertDontSee('Forgot your password');
});

it('the seeded user can sign in', function (): void {
    $this->seed(UserSeeder::class);

    $this->post('/login', [
        'email'    => 'sajadsholidev@gmail.com',
        'password' => 'Sajad!123',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

it('a user can authenticate with a known password', function (): void {
    $user = User::factory()->create([
        'email'    => 'trader@example.com',
        'password' => 'secret-password',
    ]);

    $this->post('/login', [
        'email'    => $user->email,
        'password' => 'secret-password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

it('invalid credentials do not authenticate', function (): void {
    $user = User::factory()->create();

    $this->post('/login', [
        'email'    => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('authenticated users can log out', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect('/');

    $this->assertGuest();
});

it('registration and password reset routes are disabled', function (): void {
    foreach (['/register', '/forgot-password', '/reset-password/example-token'] as $uri) {
        $this->get($uri)->assertNotFound();
    }
});
