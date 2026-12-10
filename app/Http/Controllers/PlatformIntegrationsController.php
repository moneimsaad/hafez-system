<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Services\AuditLogService;
use App\Services\IntegrationSettingsService;
use App\Services\PlatformSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

class PlatformIntegrationsController extends Controller
{
    public function edit(IntegrationSettingsService $integrations)
    {
        Gate::authorize('viewAny', PlatformSetting::class);
        $settings = app(PlatformSettingsService::class)->all();

        return view('settings.integrations', compact('settings'));
    }

    public function update(Request $request, IntegrationSettingsService $integrations, AuditLogService $audit)
    {
        Gate::authorize('update', new PlatformSetting);
        $data = $request->validate([
            'google_search_console_token' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]*$/'],
            'bing_token' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]*$/'],
            'analytics_id' => ['nullable', 'string', 'regex:/^$|^G-[A-Z0-9]{10}$/'],
            'analytics_enabled' => ['nullable', 'boolean'],
            'smtp_enabled' => ['nullable', 'boolean'],
            'smtp_host' => ['nullable', 'required_if:smtp_enabled,1', 'string', 'max:253', 'regex:/^[A-Za-z0-9.-]+$/'],
            'smtp_port' => ['nullable', 'required_if:smtp_enabled,1', 'integer', Rule::in(app()->environment(['local', 'testing']) ? [465, 587, 1025] : [465, 587])],
            'smtp_encryption' => ['nullable', 'required_if:smtp_enabled,1', Rule::in(app()->environment(['local', 'testing']) ? ['tls', 'ssl', 'none'] : ['tls', 'ssl'])],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:1000'],
            'smtp_remove_password' => ['nullable', 'boolean'],
            'smtp_from_address' => ['nullable', 'required_if:smtp_enabled,1', 'email', 'max:255'],
            'smtp_from_name' => ['nullable', 'string', 'max:255'],
        ]);
        $settings = [
            'google.search_console_verification' => trim($data['google_search_console_token'] ?? ''),
            'bing.token' => trim($data['bing_token'] ?? ''),
            'smtp.enabled' => $request->boolean('smtp_enabled'),
            'smtp.host' => trim($data['smtp_host'] ?? ''),
            'smtp.port' => $data['smtp_port'] ?? 587,
            'smtp.encryption' => $data['smtp_encryption'] ?? 'tls',
            'smtp.username' => $data['smtp_username'] ?? '',
            'smtp.password' => $request->boolean('smtp_remove_password') ? '' : (array_key_exists('smtp_password', $data) && $data['smtp_password'] !== '' ? $data['smtp_password'] : null),
            'smtp.from_address' => $data['smtp_from_address'] ?? '',
            'smtp.from_name' => $data['smtp_from_name'] ?? '',
        ];

        if ($request->exists('analytics_id') || $request->exists('analytics_enabled')) {
            $settings['analytics.measurement_id'] = strtoupper(trim($data['analytics_id'] ?? ''));
            $settings['analytics.enabled'] = $request->boolean('analytics_enabled');
        }

        $integrations->set($settings);
        $integrations->applyRuntimeMailConfiguration();
        $audit->record($request->user()->id, 'integrations.updated', PlatformSetting::class, 1);

        return back()->with('status', 'تم حفظ إعدادات التكاملات. الحفظ لا يعني التحقق الخارجي.');
    }

    public function updateAnalytics(Request $request, IntegrationSettingsService $integrations, AuditLogService $audit)
    {
        Gate::authorize('update', new PlatformSetting);

        $data = $request->validate([
            'analytics_id' => ['required', 'string', 'regex:/^G-[A-Z0-9]{10}$/'],
            'analytics_enabled' => ['required', 'boolean'],
        ]);

        $integrations->set([
            'analytics.measurement_id' => strtoupper(trim($data['analytics_id'])),
            'analytics.enabled' => $request->boolean('analytics_enabled'),
        ]);

        $audit->record($request->user()->id, 'integrations.analytics.updated', PlatformSetting::class, 1);

        return back()->with('status', 'تم حفظ إعدادات Google Analytics فقط.');
    }

    public function verify(Request $request, AuditLogService $audit)
    {
        Gate::authorize('viewAny', PlatformSetting::class);
        $settings = app(PlatformSettingsService::class);
        $hasGsc = filled($settings->get('google.search_console_verification'));
        $hasBing = filled($settings->get('integration.bing.token'));
        $body = view('welcome', ['competitions' => collect()])->render();
        $valid = (! $hasGsc || str_contains($body, 'name="google-site-verification"')) && (! $hasBing || str_contains($body, 'name="msvalidate.01"')) && Route::has('sitemap');

        return back()->with($valid ? 'status' : 'error', $valid ? 'تم التحقق محليًا من علامات التحقق. لم يتم الاتصال بمحرك البحث.' : 'تعذر العثور على علامة التحقق في الصفحة العامة.');
    }

    public function removeSmtp(Request $request, IntegrationSettingsService $integrations, AuditLogService $audit)
    {
        Gate::authorize('update', new PlatformSetting);
        $integrations->set([
            'smtp.enabled' => false,
            'smtp.host' => '',
            'smtp.port' => 587,
            'smtp.encryption' => 'tls',
            'smtp.username' => '',
            'smtp.password' => '',
            'smtp.from_address' => '',
            'smtp.from_name' => '',
            'smtp.last_test_status' => '',
            'smtp.last_test_at' => '',
            'smtp.last_success_at' => '',
        ]);
        $integrations->applyRuntimeMailConfiguration();
        $audit->record($request->user()->id, 'smtp.removed', PlatformSetting::class, 1);

        return back()->with('status', 'تمت إزالة إعدادات SMTP واستعادة إعداد البريد من بيئة التشغيل.');
    }

    public function testSmtp(Request $request, IntegrationSettingsService $integrations, AuditLogService $audit)
    {
        Gate::authorize('update', new PlatformSetting);
        $key = 'smtp-test:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 2)) {
            return back()->withErrors(['smtp' => 'تجاوزت حد اختبارات البريد. حاول لاحقًا.']);
        }
        RateLimiter::hit($key, 300);
        $host = (string) $integrations->get('smtp.host', '');
        $port = (int) $integrations->get('smtp.port', 587);
        $from = $integrations->get('smtp.from_address');
        if (! filter_var($from, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors(['smtp' => 'أدخل عنوان مرسل صالحًا قبل الاختبار.']);
        }
        $previousMailer = config('mail.mailers.integration_smtp');
        $previousFrom = config('mail.from');
        config(['mail.mailers.integration_smtp' => ['transport' => 'pinned_smtp', 'host' => $host, 'port' => $port, 'encryption' => $integrations->get('smtp.encryption'), 'username' => $integrations->get('smtp.username'), 'password' => $integrations->get('smtp.password'), 'timeout' => 8, 'local_domain' => parse_url(config('app.url'), PHP_URL_HOST)], 'mail.from.address' => $from, 'mail.from.name' => $integrations->get('smtp.from_name', 'Hafez System')]);
        try {
            Mail::mailer('integration_smtp')->raw('اختبار إعدادات البريد في Hafez System.', function ($message) use ($from) {
                $message->to($from)->subject('اختبار إعدادات البريد الإلكتروني');
            });
            $integrations->set(['smtp.last_test_status' => 'accepted', 'smtp.last_test_at' => now()->toIso8601String(), 'smtp.last_success_at' => now()->toIso8601String()]);
            $audit->record($request->user()->id, 'smtp.test.sent', PlatformSetting::class, 1);

            return back()->with('status', 'قبل خادم SMTP رسالة الاختبار؛ تحقق من صندوق البريد لإثبات الوصول.');
        } catch (\Throwable) {
            $integrations->set(['smtp.last_test_status' => 'failed', 'smtp.last_test_at' => now()->toIso8601String()]);
            $audit->record($request->user()->id, 'smtp.test.failed', PlatformSetting::class, 1);

            return back()->withErrors(['smtp' => 'فشل اتصال أو مصادقة SMTP. راجع المضيف والمنفذ والتشفير والبيانات دون مشاركة كلمة المرور.']);
        } finally {
            Mail::purge('integration_smtp');
            config(['mail.mailers.integration_smtp' => $previousMailer, 'mail.from' => $previousFrom]);
        }
    }
}
