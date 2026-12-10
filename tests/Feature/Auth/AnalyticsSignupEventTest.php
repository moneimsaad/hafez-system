<?php

use App\Mail\OtpCodeMail;
use App\Models\User;
use App\Services\PlatformSettingsService;
use Illuminate\Support\Facades\Mail;

function enableAnalyticsForSignupTests(): void
{
    app(PlatformSettingsService::class)->update([
        'integration.analytics.measurement_id' => 'G-ABCDEF1234',
        'integration.analytics.enabled' => true,
    ]);
}

function createAnalyticsTestRegistration(): OtpCodeMail
{
    Mail::fake();

    test()->post('/organizer/register', [
        'name' => 'Synthetic Organizer',
        'organization_name' => 'Synthetic Organization',
        'username' => 'synthetic_analytics_org',
        'email' => 'synthetic-analytics@example.test',
        'phone' => '01000000000',
        'password' => 'SyntheticPassword!2026',
        'password_confirmation' => 'SyntheticPassword!2026',
    ])->assertRedirect(route('otp.verify.form'));

    return Mail::queued(OtpCodeMail::class)->first();
}

it('emits one server-authorized signup signal only after registration OTP activates the account', function () {
    enableAnalyticsForSignupTests();
    $mail = createAnalyticsTestRegistration();

    $this->post('/otp/verify', ['code' => $mail->code])->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'email' => 'synthetic-analytics@example.test',
        'status' => 'active',
    ]);

    $dashboard = $this->get(route('dashboard'))->assertOk();
    $dashboard->assertSee('const signupCompleted = true;', false)
        ->assertSee("if (signupCompleted) track('sign_up', {method: 'email_otp'});", false)
        ->assertDontSee('synthetic-analytics@example.test');
});

it('does not produce a signup signal for ordinary login', function () {
    enableAnalyticsForSignupTests();
    $user = User::factory()->create([
        'email' => 'existing-analytics@example.test',
        'password' => bcrypt('ExistingPassword!2026'),
        'status' => 'active',
        'email_verified_at' => now(),
    ]);

    $this->post('/login', ['email' => $user->email, 'password' => 'ExistingPassword!2026'])
        ->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))->assertOk()->assertDontSee('const signupCompleted = true;', false);
});

it('does not produce a signup signal when an authenticated user opens a protected page', function () {
    enableAnalyticsForSignupTests();
    $user = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('const signupCompleted = true;', false)
        ->assertDontSee("gtag('event', 'sign_up',", false);
});

it('consumes the registration signal so refreshing the dashboard cannot repeat sign_up', function () {
    enableAnalyticsForSignupTests();
    $mail = createAnalyticsTestRegistration();
    $this->post('/otp/verify', ['code' => $mail->code])->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))->assertOk()->assertSee('const signupCompleted = true;', false);
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('const signupCompleted = true;', false)
        ->assertDontSee("gtag('event', 'sign_up',", false);
});

it('does not produce a signup signal when OTP verification fails', function () {
    enableAnalyticsForSignupTests();
    $mail = createAnalyticsTestRegistration();

    $this->post('/otp/verify', ['code' => '0000'])->assertRedirect();
    $this->assertGuest();
    $this->get(route('otp.verify.form'))
        ->assertOk()
        ->assertDontSee('const signupCompleted = true;', false);
});

it('keeps analytics unloaded until explicit acceptance and sends no signup data without consent', function () {
    $markup = view('components.analytics-consent', [
        'integrations' => ['ga_enabled' => true, 'ga_id' => 'G-ABCDEF1234'],
        'trackPageView' => false,
        'showBanner' => false,
        'signupCompleted' => true,
    ])->render();

    expect($markup)
        ->toContain("localStorage.getItem(key) !== 'accepted'")
        ->toContain("if (savedChoice === 'accepted' && shouldLoad) load();")
        ->toContain("if (signupCompleted) track('sign_up', {method: 'email_otp'});")
        ->not->toContain('email:')
        ->not->toContain('phone:')
        ->not->toContain('user_id:');
});

it('allows one signup event after consent when the successful OTP signal is present', function () {
    $markup = view('components.analytics-consent', [
        'integrations' => ['ga_enabled' => true, 'ga_id' => 'G-ABCDEF1234'],
        'trackPageView' => false,
        'showBanner' => false,
        'signupCompleted' => true,
    ])->render();

    expect($markup)
        ->toContain("button.dataset.consent === 'accepted') load();")
        ->toContain("if (signupCompleted) track('sign_up', {method: 'email_otp'});")
        ->toContain("const track = (name, parameters = {}) => { if (localStorage.getItem(key) === 'accepted' && loaded && window.gtag)");
});

it('stops future analytics events after consent is revoked', function () {
    $markup = view('components.analytics-consent', [
        'integrations' => ['ga_enabled' => true, 'ga_id' => 'G-ABCDEF1234'],
        'trackPageView' => true,
        'showBanner' => true,
    ])->render();

    expect($markup)
        ->toContain("window.revokeAnalyticsConsent = () => { localStorage.setItem(key, 'denied'); deny();")
        ->toContain("if (localStorage.getItem(key) === 'accepted' && loaded && window.gtag)")
        ->toContain("button.dataset.consent === 'accepted') load(); else deny();");
});
