<?php

namespace App\Services;

use Illuminate\Support\Str;

class SeoMetadata
{
    public function allowsIndexing(): bool
    {
        if (! app()->environment('production') || ! (bool) config('seo.indexing_enabled')) {
            return false;
        }

        $baseUrl = (string) config('seo.base_url');
        $baseHost = parse_url($baseUrl, PHP_URL_HOST);
        $host = request()->getHost();
        $scheme = strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME));

        return $scheme === 'https'
            && $baseHost !== null
            && Str::lower($host) === Str::lower($baseHost)
            && ! $this->isNonPublicHost($host);
    }

    public function canonical(?string $path = null): string
    {
        $base = rtrim((string) config('seo.base_url'), '/');
        $path ??= request()->getPathInfo();
        $parsedPath = parse_url($path, PHP_URL_PATH) ?: '/';
        $query = parse_url($path, PHP_URL_QUERY);
        if (str_starts_with($path, 'http') && ! $this->isCanonicalHost($path)) {
            $query = null;
        }

        return $base.'/'.ltrim($parsedPath, '/').($query ? '?'.$query : '');
    }

    public function isCanonicalHost(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        $canonicalHost = parse_url((string) config('seo.base_url'), PHP_URL_HOST);

        return $host !== null && Str::lower($host) === Str::lower((string) $canonicalHost);
    }

    private function isNonPublicHost(string $host): bool
    {
        $host = Str::lower($host);

        if (filter_var($host, FILTER_VALIDATE_IP) || in_array($host, ['localhost', 'example.com', 'example.net', 'example.org'], true)) {
            return true;
        }

        foreach (['.localhost', '.local', '.test', '.invalid', '.example', '.example.com', '.example.net', '.example.org'] as $suffix) {
            if (Str::endsWith($host, $suffix)) {
                return true;
            }
        }

        return false;
    }
}
