<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\UserSeeder;

test('the login screen can be rendered without registration links', function (): void {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Welcome back.')
        ->assertDontSee('Sign up')
        ->assertDontSee('Forgot your password');
});

test('the seeded user can sign in', function (): void {
    $this->seed(UserSeeder::class);

    $this->post('/login', [
        'email'    => 'sajadsholidev@gmail.com',
        'password' => 'Sajad!123',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

test('a user can authenticate with a known password', function (): void {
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

test('invalid credentials do not authenticate', function (): void {
    $user = User::factory()->create();

    $this->post('/login', [
        'email'    => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('authenticated users can log out', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect('/');

    $this->assertGuest();
});

test('registration and password reset routes are disabled', function (string $uri): void {
    $this->get($uri)->assertNotFound();
})->with(['/register', '/forgot-password', '/reset-password/example-token']);
