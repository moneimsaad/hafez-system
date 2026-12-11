<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizerRegistrationRequest;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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

    public function checkUsernameAvailability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'regex:/^[A-Za-z0-9_]{3,50}$/'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255'],
        ], [
            'username.regex' => 'اسم المستخدم يجب أن يتكون من 3 إلى 50 حرفاً إنجليزياً أو رقماً أو شرطة سفلية.',
        ]);

        $username = strtolower(trim($validated['username']));
        $query = User::query()->whereRaw('LOWER(username) = ?', [$username]);
        $email = strtolower(trim((string) ($validated['email'] ?? '')));

        if ($email !== '') {
            $pendingUser = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->where('role', 'User')
                ->where('status', 'inactive')
                ->whereNull('email_verified_at')
                ->first();

            if ($pendingUser && strtolower((string) $pendingUser->username) === $username) {
                $query->whereKeyNot($pendingUser->getKey());
            }
        }

        return response()->json(['available' => ! $query->exists()]);
    }

    public function store(StoreOrganizerRegistrationRequest $request, OtpService $otp): RedirectResponse
    {
        $email = strtolower(trim((string) $request->validated('email')));
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', 'User')
            ->first();

        if (! $user) {
            try {
                $user = DB::transaction(fn () => User::create([
                    ...$request->safe()->only(['name', 'organization_name', 'username', 'email', 'phone']),
                    'password' => Hash::make($request->validated('password')),
                    'role' => 'User',
                    'status' => 'inactive',
                    'email_verified_at' => null,
                ]));
            } catch (UniqueConstraintViolationException) {
                $isDuplicateUsername = User::query()->whereRaw('LOWER(username) = ?', [strtolower((string) $request->validated('username'))])->exists();
                $field = $isDuplicateUsername ? 'username' : 'email';
                $message = $isDuplicateUsername
                    ? 'اسم المستخدم مستخدم بالفعل، اختر اسماً آخر.'
                    : 'البريد الإلكتروني مستخدم بالفعل، راجع بيانات التسجيل.';

                throw ValidationException::withMessages([
                    $field => $message,
                ]);
            }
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
