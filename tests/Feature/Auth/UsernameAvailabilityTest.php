<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

function organizerRegistrationPayloadForUsername(string $username, string $email): array
{
    return [
        'name' => 'Organizer Test',
        'organization_name' => 'Test Organization',
        'username' => $username,
        'email' => $email,
        'phone' => '01000000000',
        'password' => 'UniquePassword!2026',
        'password_confirmation' => 'UniquePassword!2026',
    ];
}

test('organizer registration accepts short english usernames with optional numbers and underscores', function () {
    Mail::fake();

    foreach (['ali', 'omar', 'saad', 'ABED', 'mohamed', 'hafez', 'monem', 'ali123', 'omar_12'] as $index => $username) {
        $response = $this->post(route('organizer.register.store'), organizerRegistrationPayloadForUsername($username, "short-{$index}@example.test"));
        $response->assertRedirect(route('otp.verify.form'));
    }

    expect(User::query()->whereIn('email', collect(range(0, 8))->map(fn ($index) => "short-{$index}@example.test"))->count())->toBe(9)
        ->and(User::query()->where('email', 'short-3@example.test')->value('username'))->toBe('abed');
});

test('organizer registration rejects usernames shorter than three or containing unsupported characters', function () {
    Mail::fake();

    foreach (['ab', 'a-', 'حافظ'] as $index => $username) {
        $this->from(route('organizer.register'))
            ->post(route('organizer.register.store'), organizerRegistrationPayloadForUsername($username, "invalid-{$index}@example.test"))
            ->assertSessionHasErrors('username');
    }

    expect(User::query()->whereIn('email', collect(range(0, 2))->map(fn ($index) => "invalid-{$index}@example.test"))->count())->toBe(0);
});

test('username availability reports only a boolean and compares names without case sensitivity', function () {
    User::factory()->create(['username' => 'existing_name']);

    $this->postJson(route('organizer.username-availability'), ['username' => 'new_name'])
        ->assertOk()->assertExactJson(['available' => true]);
    $this->postJson(route('organizer.username-availability'), ['username' => 'EXISTING_NAME'])
        ->assertOk()->assertExactJson(['available' => false]);
    $this->postJson(route('organizer.username-availability'), ['username' => 'ab'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('username');
});

test('a pending organizer can continue using their own reserved username only with their matching email', function () {
    User::factory()->create([
        'username' => 'pending_owner', 'email' => 'pending@example.test',
        'role' => 'User', 'status' => 'inactive', 'email_verified_at' => null,
    ]);

    $this->postJson(route('organizer.username-availability'), ['username' => 'pending_owner', 'email' => 'pending@example.test'])
        ->assertOk()->assertExactJson(['available' => true]);
    $this->postJson(route('organizer.username-availability'), ['username' => 'pending_owner', 'email' => 'other@example.test'])
        ->assertOk()->assertExactJson(['available' => false]);
});

test('username checks are rate limited and existing database uniqueness remains enforced', function () {
    RateLimiter::clear('username-availability|127.0.0.1');
    $indexes = Schema::getIndexes('users');
    expect(collect($indexes)->contains(fn (array $index) => ($index['unique'] ?? false) && in_array('username', $index['columns'] ?? [], true)))->toBeTrue();

    User::factory()->create(['username' => 'unique_name']);
    expect(fn () => User::factory()->create(['username' => 'unique_name']))->toThrow(QueryException::class);

    for ($attempt = 0; $attempt < 20; $attempt++) {
        $this->postJson(route('organizer.username-availability'), ['username' => 'new_name'])->assertOk();
    }
    $this->postJson(route('organizer.username-availability'), ['username' => 'new_name'])->assertTooManyRequests();
});
