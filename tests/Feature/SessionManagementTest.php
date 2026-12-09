<?php

use App\Mail\OtpCodeMail;
use App\Models\User;
use App\Services\SessionRevocationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

it('uses a finite rolling session window that survives a normal browser close', function () {
    expect(config('session.lifetime'))->toBe(10080)
        ->and(config('session.expire_on_close'))->toBeFalse()
        ->and(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax');
});

it('regenerates the session identifier on login and invalidates the session on logout', function () {
    $user = User::factory()->create(['status' => 'active', 'email_verified_at' => now(), 'password' => Hash::make('session-password')]);
    $this->get('/login')->assertOk();
    $oldSessionId = session()->getId();

    $this->post('/login', ['email' => $user->email, 'password' => 'session-password'])
        ->assertRedirect(route('dashboard'));
    expect(session()->getId())->not->toBe($oldSessionId);

    $authenticatedSessionId = session()->getId();
    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
    expect(session()->getId())->not->toBe($authenticatedSessionId);
});

it('revokes database sessions while preserving only an explicitly retained current session', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();
    DB::table(config('session.table'))->insert([
        ['id' => 'session-current', 'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => 'session-other-a', 'user_id' => $user->id, 'ip_address' => '127.0.0.2', 'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => 'session-other-b', 'user_id' => $user->id, 'ip_address' => '127.0.0.3', 'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => 'session-unrelated', 'user_id' => null, 'ip_address' => '127.0.0.4', 'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp],
    ]);

    app(SessionRevocationService::class)->revokeFor($user, 'session-current');

    expect(DB::table('sessions')->pluck('id')->sort()->values()->all())
        ->toBe(['session-current', 'session-unrelated']);
});

it('revokes other sessions and logs out stale authenticated sessions after a password change', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create(['password' => Hash::make('old-password')]);
    $oldPasswordHash = $user->getAuthPassword();

    $this->actingAs($user)->get('/profile')->assertOk();
    $currentSessionId = session()->getId();
    DB::table('sessions')->where('id', $currentSessionId)->update(['user_id' => $user->id]);
    DB::table('sessions')->insert([
        ['id' => 'password-change-other-session', 'user_id' => $user->id, 'ip_address' => '127.0.0.2', 'user_agent' => 'other', 'payload' => '', 'last_activity' => now()->timestamp],
    ]);
    $oldRememberToken = $user->fresh()->remember_token;

    $this->put('/password', [
        'current_password' => 'old-password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect();

    expect(DB::table('sessions')->where('id', 'password-change-other-session')->exists())->toBeFalse()
        ->and($user->fresh()->remember_token)->not->toBe($oldRememberToken);
    $this->withSession(['password_hash_web' => $oldPasswordHash])
        ->get('/profile')
        ->assertRedirect(route('login'));
});

it('revokes all database sessions when resetting a password', function () {
    config(['session.driver' => 'database']);
    Mail::fake();
    $user = User::factory()->create(['password' => Hash::make('old-password')]);
    DB::table('sessions')->insert([
        ['id' => 'reset-session-a', 'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => 'reset-session-b', 'user_id' => $user->id, 'ip_address' => '127.0.0.2', 'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp],
    ]);
    $oldRememberToken = $user->remember_token;

    $this->post('/forgot-password', ['email' => $user->email])->assertRedirect(route('otp.verify.form'));
    $mail = null;
    Mail::assertQueued(OtpCodeMail::class, function (OtpCodeMail $queued) use (&$mail): bool {
        $mail = $queued;

        return true;
    });
    $this->post('/otp/verify', ['code' => $mail->code])->assertRedirect();
    $resetToken = session('password_reset_token');

    $this->post('/reset-password', [
        'token' => $resetToken,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect(route('login'));

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0)
        ->and($user->fresh()->remember_token)->not->toBe($oldRememberToken)
        ->and(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});
