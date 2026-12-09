<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function adminSeederConfig(array $values): void
{
    Config::set('platform_admin', [
        'name' => $values['HAFEZ_ADMIN_NAME'] ?? '',
        'email' => $values['HAFEZ_ADMIN_EMAIL'] ?? '',
        'phone' => $values['HAFEZ_ADMIN_PHONE'] ?? '',
        'password' => $values['HAFEZ_ADMIN_PASSWORD'] ?? '',
    ]);
}

it('creates an explicit active verified platform admin', function () {
    adminSeederConfig([
        'HAFEZ_ADMIN_NAME' => 'QA Platform Admin',
        'HAFEZ_ADMIN_EMAIL' => 'qa-admin@example.test',
        'HAFEZ_ADMIN_PHONE' => '01012345678',
        'HAFEZ_ADMIN_PASSWORD' => 'qa-secret-password',
    ]);

    $this->seed(AdminUserSeeder::class);
    $admin = User::where('email', 'qa-admin@example.test')->firstOrFail();

    expect($admin->role)->toBe('Platform Admin')
        ->and($admin->status)->toBe('active')
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('qa-secret-password', $admin->password))->toBeTrue();
});
it('is idempotent when seeded repeatedly with the same email', function () {
    adminSeederConfig([
        'HAFEZ_ADMIN_NAME' => 'QA Platform Admin',
        'HAFEZ_ADMIN_EMAIL' => 'qa-admin@example.test',
        'HAFEZ_ADMIN_PHONE' => '01012345678',
        'HAFEZ_ADMIN_PASSWORD' => 'qa-secret-password',
    ]);

    $this->seed(AdminUserSeeder::class);
    $admin = User::where('email', 'qa-admin@example.test')->firstOrFail();
    $originalPassword = $admin->password;
    $admin->forceFill(['name' => 'Owner-customized name', 'phone' => '01099998888'])->save();
    $customized = $admin->fresh();

    $this->seed(AdminUserSeeder::class);

    expect(User::where('email', 'qa-admin@example.test')->count())->toBe(1)
        ->and($admin->fresh()->password)->toBe($originalPassword)
        ->and($admin->fresh()->name)->toBe($customized->name)
        ->and($admin->fresh()->phone)->toBe($customized->phone);
});

it('fails safely when required admin credentials are missing', function () {
    adminSeederConfig([]);

    expect(fn () => $this->seed(AdminUserSeeder::class))
        ->toThrow(InvalidArgumentException::class, 'Required HAFEZ_ADMIN_* environment variables are missing.');
    expect(User::count())->toBe(0);
});

it('does not take over an existing non-admin account with the configured email', function () {
    adminSeederConfig([
        'HAFEZ_ADMIN_NAME' => 'QA Platform Admin',
        'HAFEZ_ADMIN_EMAIL' => 'qa-admin@example.test',
        'HAFEZ_ADMIN_PHONE' => '01012345678',
        'HAFEZ_ADMIN_PASSWORD' => 'qa-secret-password',
    ]);
    $user = User::factory()->create(['email' => 'qa-admin@example.test', 'role' => 'Organizer']);
    $before = $user->only(['name', 'phone', 'password', 'role', 'status']);

    expect(fn () => $this->seed(AdminUserSeeder::class))
        ->toThrow(RuntimeException::class, 'The configured Platform Admin email already belongs to a conflicting account. No existing account was changed.');
    expect($user->fresh()->only(['name', 'phone', 'password', 'role', 'status']))->toBe($before);
});
