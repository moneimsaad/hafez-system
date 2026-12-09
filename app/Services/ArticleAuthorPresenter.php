<?php

namespace App\Services;

use App\Models\Article;

class ArticleAuthorPresenter
{
    public function forArticle(Article $article): ?array
    {
        if (in_array($article->slug, config('knowledge.public_author.article_slugs', []), true)) {
            $name = trim((string) config('knowledge.public_author.name', ''));

            if ($name !== '') {
                return [
                    'name' => $name,
                    'linkedin_url' => $this->validLinkedInUrl(config('knowledge.public_author.linkedin_url')),
                ];
            }
        }

        return $article->author ? ['name' => $article->author->name, 'linkedin_url' => null] : null;
    }

    private function validLinkedInUrl(mixed $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = rawurldecode((string) ($parts['path'] ?? ''));
        if (($parts['scheme'] ?? null) !== 'https'
            || ! in_array($host, ['linkedin.com', 'www.linkedin.com'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || isset($parts['query']) || isset($parts['fragment'])
            || ! preg_match('~\A/in/[A-Za-z0-9._-]+/?\z~D', $path)) {
            return null;
        }

        return $url;
    }
}
