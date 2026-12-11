<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('organizer registration username pattern is valid in modern browsers', function () {
    $this->get(route('organizer.register'))
        ->assertOk()
        ->assertSee('pattern="[A-Za-z0-9_]{3,50}"', false)
        ->assertSee('novalidate', false);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can sign in when the email address contains uppercase letters', function () {
    $user = User::factory()->create(['email' => 'uppercase-login@example.test']);

    $response = $this->post('/login', [
        'email' => 'UPPERCASE-LOGIN@EXAMPLE.TEST',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('active unverified users can request verification but cannot use organizer features', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create([
        'role' => 'User',
        'status' => 'active',
        'email' => 'unverified-organizer@example.test',
    ]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk();
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    $this->get(route('competitions.index'))->assertRedirect(route('verification.notice'));
    $this->post(route('verification.send'))->assertRedirect();

    Notification::assertSentTo($user, VerifyEmail::class);
    expect($user->fresh()->email_verified_at)->toBeNull();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
