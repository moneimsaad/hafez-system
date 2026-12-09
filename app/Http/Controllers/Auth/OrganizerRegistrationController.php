<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizerRegistrationRequest;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrganizerRegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.organizer-register');
    }

    public function suggestUsername(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
        ]);
        $base = (string) Str::of((string) ($validated['name'] ?? ''))
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->limit(34, '');
        $base = $base !== '' ? $base : 'organizer';

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = $base.'_'.Str::lower(Str::random(5));

            if (! User::query()->whereRaw('LOWER(username) = ?', [$candidate])->exists()) {
                return response()->json(['username' => $candidate]);
            }
        }

        return response()->json(['message' => 'تعذر توليد اسم مستخدم متاح الآن. حاول مرة أخرى.'], 503);
    }

    public function store(StoreOrganizerRegistrationRequest $request, OtpService $otp): RedirectResponse
    {
        $email = strtolower(trim((string) $request->validated('email')));
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', 'User')
            ->first();

        if (! $user) {
            $user = DB::transaction(fn () => User::create([
                ...$request->safe()->only(['name', 'organization_name', 'username', 'email', 'phone']),
                'password' => Hash::make($request->validated('password')),
                'role' => 'User',
                'status' => 'inactive',
                'email_verified_at' => null,
            ]));
        }

        $challenge = $otp->issue($user, OtpService::REGISTRATION);
        $request->session()->put([
            'otp_challenge_id' => $challenge->id,
            'otp_purpose' => OtpService::REGISTRATION,
            'otp_email' => $user->email,
            'otp_resend_available_at' => now()->addSeconds(config('otp.resend_cooldown_seconds'))->timestamp,
        ]);

        return redirect()->route('otp.verify.form');
    }
}
