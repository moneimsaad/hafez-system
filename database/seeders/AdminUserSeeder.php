<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = trim((string) config('platform_admin.name', ''));
        $email = trim((string) config('platform_admin.email', ''));
        $phone = trim((string) config('platform_admin.phone', ''));
        $password = (string) config('platform_admin.password', '');

        if ($name === '' || $email === '' || $phone === '' || trim($password) === '') {
            throw new \InvalidArgumentException('Required HAFEZ_ADMIN_* environment variables are missing.');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('HAFEZ_ADMIN_EMAIL must be a valid email address.');
        }

        if (! preg_match('/^(010|011|012|015)\d{8}$/', $phone)) {
            throw new \InvalidArgumentException('HAFEZ_ADMIN_PHONE must be a valid Egyptian mobile number.');
        }

        $existing = User::where('email', $email)->first();

        if ($existing) {
            if ($existing->role !== 'Platform Admin' || $existing->status !== 'active') {
                throw new \RuntimeException('The configured Platform Admin email already belongs to a conflicting account. No existing account was changed.');
            }

            return;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => Hash::make($password),
            'role' => 'Platform Admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
    }
}
