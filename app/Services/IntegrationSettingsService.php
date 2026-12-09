<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

class IntegrationSettingsService
{
    public function get(string $key, mixed $default = null): mixed
    {
        $storageKey = $key === 'google.search_console_verification'
            ? $key
            : 'integration.'.$key;
        $value = app(PlatformSettingsService::class)->get($storageKey, $default);
        if ($key === 'smtp.password' && filled($value)) {
            try {
                return Crypt::decryptString($value);
            } catch (\Throwable) {
                return $default;
            }
        }

        return $value;
    }

    public function set(array $values): void
    {
        $stored = [];
        foreach ($values as $key => $value) {
            $fullKey = $key === 'google.search_console_verification' ? $key : 'integration.'.$key;
            if ($key === 'smtp.password' && $value === null) {
                continue;
            }
            $stored[$fullKey] = $key === 'smtp.password' && filled($value) ? Crypt::encryptString((string) $value) : (is_bool($value) ? ($value ? '1' : '0') : (string) ($value ?? ''));
        }
        app(PlatformSettingsService::class)->update($stored);
        Cache::forget('platform.settings');
    }

    public function applyRuntimeMailConfiguration(): void
    {
        $fallback = config('integrations.mail_fallback', config('mail'));

        if (! $this->get('smtp.enabled', false)) {
            config(['mail' => $fallback]);
            Mail::forgetMailers();

            return;
        }

        $fallback['default'] = 'smtp';
        $fallback['mailers']['smtp'] = [
            'transport' => 'pinned_smtp',
            'host' => $this->get('smtp.host'),
            'port' => (int) $this->get('smtp.port', 587),
            'encryption' => $this->get('smtp.encryption', 'tls'),
            'username' => $this->get('smtp.username'),
            'password' => $this->get('smtp.password'),
            'timeout' => 8,
            'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST),
        ];
        $fallback['from']['address'] = $this->get('smtp.from_address');
        $fallback['from']['name'] = $this->get('smtp.from_name', 'Hafez System');
        config(['mail' => $fallback]);
        Mail::forgetMailers();
    }

    public function allPublic(): array
    {
        $settings = app(PlatformSettingsService::class);

        return [
            'gsc_token' => $settings->get('google.search_console_verification', ''),
            'bing_token' => $settings->get('integration.bing.token', ''),
            'ga_id' => $settings->get('integration.analytics.measurement_id', ''),
            'ga_enabled' => $settings->boolean('integration.analytics.enabled', false),
            'custom_smtp' => $settings->boolean('integration.smtp.enabled', false),
        ];
    }
}
