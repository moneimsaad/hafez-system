<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

function managedUserPayload(User $user, array $overrides = []): array
{
    return array_merge(['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone ?: '01000000000', 'role' => $user->role, 'status' => $user->status], $overrides);
}

it('keeps activation separate from email verification and clears verification on email change', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $user = User::factory()->unverified()->create(['role' => 'User', 'status' => 'inactive']);
    $this->actingAs($admin)->put(route('users.update', $user), managedUserPayload($user, ['status' => 'active']))->assertRedirect();
    expect($user->fresh()->status)->toBe('active')->and($user->fresh()->email_verified_at)->toBeNull();
    $verified = User::factory()->create(['role' => 'User']);
    $this->put(route('users.update', $verified), managedUserPayload($verified, ['email' => 'changed@example.test']))->assertRedirect();
    expect($verified->fresh()->email_verified_at)->toBeNull();
});

it('rejects privileged account creation and prevents disabling the last active admin', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $this->actingAs($admin)->post(route('users.store'), ['name' => 'Example', 'email' => 'new@example.test', 'phone' => '01000000000', 'role' => 'Platform Admin', 'status' => 'active', 'password' => 'example123', 'password_confirmation' => 'example123'])->assertSessionHasErrors('role');
    $this->put(route('users.update', $admin), managedUserPayload($admin, ['status' => 'inactive']))->assertSessionHasErrors('status');
    expect($admin->fresh()->status)->toBe('active');
});

it('creates ordinary accounts without marking their email verified and restricts administrative deletion', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $this->actingAs($admin)->post(route('users.store'), ['name' => 'Example', 'email' => 'new@example.test', 'phone' => '01000000000', 'role' => 'User', 'status' => 'active', 'password' => 'example123', 'password_confirmation' => 'example123'])->assertRedirect();
    $user = User::where('email', 'new@example.test')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();
    $this->delete(route('users.destroy', $user))->assertSessionHasErrors('user');
    $this->assertDatabaseHas('users', ['id' => $user->id]);
});

it('denies a suspended account with an existing session and permits reactivation', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $user = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $this->actingAs($admin)->put(route('users.update', $user), managedUserPayload($user, ['status' => 'inactive']))->assertRedirect();
    $this->actingAs($user->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
    $this->actingAs($admin)->put(route('users.update', $user->fresh()), managedUserPayload($user->fresh(), ['status' => 'active']))->assertRedirect();
    expect($user->fresh()->status)->toBe('active');
});

it('revokes remembered access and database sessions when an account is suspended', function () {
    config(['session.driver' => 'database']);
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $user = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $user->forceFill(['remember_token' => 'existing-remember-token'])->save();
    DB::table('sessions')->insert([
        ['id' => 'suspended-session-a', 'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => 'suspended-session-b', 'user_id' => $user->id, 'ip_address' => '127.0.0.2', 'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp],
    ]);

    $this->actingAs($admin)->put(route('users.update', $user), managedUserPayload($user, ['status' => 'inactive']))->assertRedirect();

    expect($user->fresh()->status)->toBe('inactive')
        ->and($user->fresh()->remember_token)->not->toBe('existing-remember-token')
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
});
