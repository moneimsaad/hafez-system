<?php

use App\Models\User;
use App\Services\IntegrationSettingsService;
use Illuminate\Support\Facades\Crypt;

it('keeps website integration management restricted to platform admins', function () {
    $organizer = User::factory()->create(['role' => 'User']);
    $this->actingAs($organizer)->get(route('platform-admin.integrations.edit'))->assertForbidden();
    $this->actingAs($organizer)->put(route('platform-admin.integrations.update'), ['bing_token' => 'inject'])->assertForbidden();
    $this->actingAs($organizer)->post(route('platform-admin.integrations.smtp-test'))->assertForbidden();
    $this->actingAs($organizer)->delete(route('platform-admin.integrations.smtp-remove'))->assertForbidden();
});

it('stores independent search verification and analytics settings and renders escaped SEO tags', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    $this->actingAs($admin)->put(route('platform-admin.integrations.update'), ['google_search_console_token' => 'gsc_test-123', 'bing_token' => 'bing_test_456', 'analytics_id' => 'G-ABCDEF1234', 'analytics_enabled' => '1'])->assertRedirect();
    $this->get('/')->assertOk()->assertSee('<meta name="google-site-verification" content="gsc_test-123">', false)->assertSee('<meta name="msvalidate.01" content="bing_test_456">', false)->assertSee('analytics-consent');
    $this->actingAs($admin)->post(route('platform-admin.integrations.verify'))->assertRedirect()->assertSessionHas('status');
    $this->assertDatabaseHas('settings', ['key' => 'google.search_console_verification', 'value' => 'gsc_test-123']);
    $this->assertDatabaseHas('settings', ['key' => 'integration.bing.token', 'value' => 'bing_test_456']);
    $this->actingAs($admin)->put(route('platform-admin.integrations.update'), ['google_search_console_token' => '<script>', 'bing_token' => '', 'analytics_id' => 'G-ABCDEF1234'])->assertSessionHasErrors('google_search_console_token');
});

it('encrypts SMTP passwords, preserves them on blank update and never returns them in settings HTML', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    $payload = ['smtp_enabled' => '1', 'smtp_host' => 'mail.example.test', 'smtp_port' => '587', 'smtp_encryption' => 'tls', 'smtp_username' => 'owner@example.test', 'smtp_password' => 'synthetic-secret', 'smtp_from_address' => 'owner@example.test', 'smtp_from_name' => 'Hafez Test'];
    $this->actingAs($admin)->put(route('platform-admin.integrations.update'), $payload)->assertRedirect();
    $saved = DB::table('settings')->where('key', 'integration.smtp.password')->value('value');
    expect($saved)->not->toBe('synthetic-secret')->and(Crypt::decryptString($saved))->toBe('synthetic-secret');
    $this->put(route('platform-admin.integrations.update'), array_merge($payload, ['smtp_password' => '']))->assertRedirect();
    expect(Crypt::decryptString(DB::table('settings')->where('key', 'integration.smtp.password')->value('value')))->toBe('synthetic-secret');
    $this->get(route('platform-admin.integrations.edit'))->assertOk()->assertDontSee('synthetic-secret')->assertSee('محفوظة — مخفية');
    $this->put(route('platform-admin.integrations.update'), array_merge($payload, ['smtp_password' => '', 'smtp_remove_password' => '1']))->assertRedirect();
    expect(DB::table('settings')->where('key', 'integration.smtp.password')->value('value'))->toBe('');
});

it('validates Analytics identifiers and prevents unsupported SMTP ports', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    $this->actingAs($admin)->put(route('platform-admin.integrations.update'), ['analytics_id' => '<script>', 'smtp_port' => '25'])->assertSessionHasErrors(['analytics_id', 'smtp_port']);
});

it('saves only GA4 settings through the dedicated Platform Admin form', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    $service = app(IntegrationSettingsService::class);
    $service->set([
        'google.search_console_verification' => 'keep_gsc_token',
        'bing.token' => 'keep_bing_token',
        'analytics.measurement_id' => 'G-OLDID12345',
        'analytics.enabled' => false,
        'smtp.enabled' => true,
        'smtp.host' => 'mail.example.test',
        'smtp.password' => 'keep-smtp-secret',
    ]);

    $this->actingAs($admin)->put(route('platform-admin.integrations.analytics.update'), [
        'analytics_id' => 'G-1DXMF4X1FB',
        'analytics_enabled' => '1',
    ])->assertRedirect()->assertSessionHas('status', 'تم حفظ إعدادات Google Analytics فقط.');

    expect($service->get('analytics.measurement_id'))->toBe('G-1DXMF4X1FB')
        ->and($service->get('analytics.enabled'))->toBe('1')
        ->and($service->get('google.search_console_verification'))->toBe('keep_gsc_token')
        ->and($service->get('bing.token'))->toBe('keep_bing_token')
        ->and($service->get('smtp.enabled'))->toBe('1')
        ->and($service->get('smtp.host'))->toBe('mail.example.test')
        ->and($service->get('smtp.password'))->toBe('keep-smtp-secret');
});

it('keeps GA4 settings when saving the other integration settings', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    $service = app(IntegrationSettingsService::class);
    $service->set(['analytics.measurement_id' => 'G-1DXMF4X1FB', 'analytics.enabled' => true]);

    $this->actingAs($admin)->put(route('platform-admin.integrations.update'), [
        'google_search_console_token' => '',
        'bing_token' => '',
        'smtp_enabled' => '0',
    ])->assertRedirect();

    expect($service->get('analytics.measurement_id'))->toBe('G-1DXMF4X1FB')
        ->and($service->get('analytics.enabled'))->toBe('1');
});

it('restricts dedicated GA4 saving to platform admins and renders its own form', function () {
    $organizer = User::factory()->create(['role' => 'User']);
    $this->actingAs($organizer)->put(route('platform-admin.integrations.analytics.update'), [
        'analytics_id' => 'G-1DXMF4X1FB',
        'analytics_enabled' => '1',
    ])->assertForbidden();

    $admin = User::factory()->create(['role' => 'Platform Admin']);
    $this->actingAs($admin)->get(route('platform-admin.integrations.edit'))->assertOk()
        ->assertSee('id="analytics-settings-form"', false)
        ->assertSee('form="analytics-settings-form"', false)
        ->assertSee('حفظ إعدادات GA4 فقط');
});

it('applies custom SMTP to Laravel mail and restores the environment mailer when disabled', function () {
    $service = app(IntegrationSettingsService::class);
    $service->set(['smtp.enabled' => true, 'smtp.host' => 'mail.example.test', 'smtp.port' => 587, 'smtp.encryption' => 'tls', 'smtp.username' => 'owner@example.test', 'smtp.password' => 'synthetic-secret', 'smtp.from_address' => 'owner@example.test', 'smtp.from_name' => 'Hafez Test']);
    $service->applyRuntimeMailConfiguration();

    expect(config('mail.default'))->toBe('smtp')
        ->and(config('mail.mailers.smtp.transport'))->toBe('pinned_smtp')
        ->and(config('mail.mailers.smtp.password'))->toBe('synthetic-secret');

    $service->set(['smtp.enabled' => false]);
    $service->applyRuntimeMailConfiguration();

    expect(config()->get('mail.mailers.smtp.transport'))
        ->toBe(config()->get('integrations.mail_fallback.mailers.smtp.transport'));
});

it('removes all custom SMTP settings without changing independent integrations', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    $service = app(IntegrationSettingsService::class);
    $service->set([
        'google.search_console_verification' => 'keep_gsc_token',
        'bing.token' => 'keep_bing_token',
        'analytics.measurement_id' => 'G-ABCDEF1234',
        'analytics.enabled' => true,
        'smtp.enabled' => true,
        'smtp.host' => 'mail.example.test',
        'smtp.password' => 'synthetic-secret',
    ]);

    $this->actingAs($admin)->delete(route('platform-admin.integrations.smtp-remove'))->assertRedirect();

    expect($service->get('smtp.enabled'))->toBe('0')
        ->and($service->get('smtp.host'))->toBe('')
        ->and($service->get('smtp.password'))->toBe('')
        ->and($service->get('google.search_console_verification'))->toBe('keep_gsc_token')
        ->and($service->get('bing.token'))->toBe('keep_bing_token')
        ->and($service->get('analytics.measurement_id'))->toBe('G-ABCDEF1234');
});

it('renders consent controls to change a saved analytics preference and keeps private pages free of analytics', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    $this->actingAs($admin)->put(route('platform-admin.integrations.update'), ['analytics_id' => 'G-ABCDEF1234', 'analytics_enabled' => '1'])->assertRedirect();

    $this->get('/')->assertOk()->assertSee('analytics-consent-manage')->assertSee('window.revokeAnalyticsConsent', false);
    $this->get('/')->assertSee("if (savedChoice === 'accepted' && shouldLoad)", false)
        ->assertSee("localStorage.getItem(key) !== 'accepted'", false)
        ->assertSee("script.src = 'https://www.googletagmanager.com/gtag/js?id='", false)
        ->assertDontSee('<script async src="https://www.googletagmanager.com/gtag/js', false);
    $this->get(route('dashboard'))->assertOk()->assertDontSee('googletagmanager.com/gtag/js')->assertDontSee('G-ABCDEF1234');
});

it('blocks private SMTP destinations and records a sanitized failed test result', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    app(IntegrationSettingsService::class)->set([
        'smtp.enabled' => true,
        'smtp.host' => '127.0.0.1',
        'smtp.port' => 587,
        'smtp.encryption' => 'tls',
        'smtp.username' => 'owner@example.test',
        'smtp.password' => 'synthetic-secret',
        'smtp.from_address' => 'owner@example.test',
        'smtp.from_name' => 'Hafez Test',
    ]);

    $this->actingAs($admin)->post(route('platform-admin.integrations.smtp-test'))
        ->assertRedirect()->assertSessionHasErrors('smtp')->assertDontSee('synthetic-secret');

    expect(app(IntegrationSettingsService::class)->get('smtp.last_test_status'))->toBe('failed');
});

it('rate limits SMTP test requests before they can send another message', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    app(IntegrationSettingsService::class)->set([
        'smtp.enabled' => true,
        'smtp.host' => 'mail.example.test',
        'smtp.port' => 587,
        'smtp.encryption' => 'tls',
        'smtp.from_address' => 'invalid-sender',
        'smtp.from_name' => 'Hafez Test',
    ]);

    $this->actingAs($admin);
    foreach (range(1, 3) as $_) {
        $this->post(route('platform-admin.integrations.smtp-test'))
            ->assertRedirect()
            ->assertSessionHasErrors('smtp');
    }

    $this->post(route('platform-admin.integrations.smtp-test'))->assertTooManyRequests();
});

it('sends the SMTP test message to an isolated local capture service when available', function () {
    $socket = @fsockopen('127.0.0.1', 1025, $errorCode, $errorMessage, 0.2);
    if (! $socket) {
        $this->markTestSkipped('Start the isolated local SMTP capture on 127.0.0.1:1025 to run this integration check.');
    }
    fclose($socket);

    $admin = User::factory()->create(['role' => 'Platform Admin']);
    app(IntegrationSettingsService::class)->set([
        'smtp.enabled' => true,
        'smtp.host' => 'localhost',
        'smtp.port' => 1025,
        'smtp.encryption' => 'none',
        'smtp.username' => '',
        'smtp.password' => '',
        'smtp.from_address' => 'hafez-test@example.test',
        'smtp.from_name' => 'Hafez Isolated Test',
    ]);

    $this->actingAs($admin)->post(route('platform-admin.integrations.smtp-test'))
        ->assertRedirect()->assertSessionHas('status');

    $service = app(IntegrationSettingsService::class);
    expect($service->get('smtp.last_test_status'))->toBe('accepted')
        ->and($service->get('smtp.last_success_at'))->not->toBeNull();
});
