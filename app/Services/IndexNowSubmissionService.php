<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Facades\Http;
use Throwable;

class IndexNowSubmissionService
{
    private const ENDPOINT = 'https://api.indexnow.org/indexnow';

    public function __construct(private readonly SeoMetadata $seoMetadata) {}

    public function configuredKey(): ?string
    {
        $key = trim((string) config('services.indexnow.key', ''));

        return preg_match('/^[A-Za-z0-9-]{8,128}$/', $key) === 1 ? $key : null;
    }

    public function canServeKey(string $key): bool
    {
        return $this->seoMetadata->allowsIndexing()
            && $this->configuredKey() !== null
            && hash_equals($this->configuredKey(), $key);
    }

    public function articleUrl(Article $article): string
    {
        return rtrim((string) config('seo.base_url'), '/').'/knowledge/'.rawurlencode($article->slug);
    }

    public function isPublic(Article $article): bool
    {
        return $article->status === 'published'
            && $article->published_at !== null
            && $article->published_at->lessThanOrEqualTo(now());
    }

    /** Submit only canonical public article URLs; never send request or user data. */
    public function submitArticleUrls(array $urls): bool
    {
        $key = $this->configuredKey();
        $baseUrl = (string) config('seo.base_url');
        $host = parse_url($baseUrl, PHP_URL_HOST);

        if (! $this->seoMetadata->allowsIndexing() || $key === null || ! is_string($host) || $host === '') {
            return false;
        }

        $urls = array_values(array_unique(array_filter($urls, function ($url) use ($baseUrl): bool {
            if (! is_string($url) || ! str_starts_with($url, $baseUrl.'/knowledge/')) {
                return false;
            }

            return parse_url($url, PHP_URL_HOST) === parse_url($baseUrl, PHP_URL_HOST)
                && parse_url($url, PHP_URL_SCHEME) === parse_url($baseUrl, PHP_URL_SCHEME)
                && parse_url($url, PHP_URL_QUERY) === null;
        })));

        if ($urls === []) {
            return false;
        }

        try {
            $response = Http::asJson()->connectTimeout(2)->timeout(5)->post(self::ENDPOINT, [
                'host' => $host,
                'key' => $key,
                'keyLocation' => rtrim($baseUrl, '/').'/indexnow/'.$key.'.txt',
                'urlList' => $urls,
            ]);

            return $response->successful() || $response->status() === 202;
        } catch (Throwable) {
            // IndexNow is an optional discovery hint; do not fail CMS actions if unavailable.
            return false;
        }
    }
}
