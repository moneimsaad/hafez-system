<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticleSlugRedirect;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use JsonException;
use RuntimeException;
use Throwable;

class ImportApprovedKnowledgeArticlesSeeder extends Seeder
{
    private const EXPECTED_SLUGS = [
        'planning-quran-memorization-competition',
        'quran-competition-memorization-levels',
        'online-registration-for-quran-contests',
        'paper-to-digital-quran-competition-management',
        'forming-quran-competition-committees',
        'fair-score-evaluation-rubric',
        'announcing-quran-competition-results',
        'digital-certificates-and-verification',
        'quran-competition-organization-checklist',
        'quran-competition-organization-mistakes',
        'competition-day-operations',
        'post-competition-archive',
    ];

    private const APPROVED_PUBLISHED_SLUGS = [
        'competition-day-operations',
        'post-competition-archive',
    ];

    public function run(): void
    {
        $source = database_path('seeders/data/knowledge_articles.json');

        if (! is_file($source)) {
            throw new RuntimeException('The approved knowledge article import file is missing.');
        }

        try {
            $payload = json_decode(file_get_contents($source), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('The approved knowledge article import file is invalid JSON.', previous: $exception);
        }

        $this->validatePayload($payload);
        $articles = $payload['articles'];
        $inserted = 0;
        $skipped = 0;

        DB::transaction(function () use ($articles, &$inserted, &$skipped): void {
            foreach ($articles as $item) {
                if (Article::where('slug', $item['slug'])->exists()) {
                    $skipped++;

                    continue;
                }

                if (ArticleSlugRedirect::where('old_slug', $item['slug'])->exists()) {
                    throw new RuntimeException("Article slug is already reserved by a redirect: {$item['slug']}");
                }

                $coverPath = $item['cover_image_path'];
                $absoluteCover = Storage::disk('public')->path($coverPath);
                if (! is_file($absoluteCover) || ! hash_equals($item['cover_sha256'], hash_file('sha256', $absoluteCover))) {
                    throw new RuntimeException("A knowledge article cover is missing or has an unexpected checksum: {$item['slug']}");
                }

                Article::create([
                    'title' => $item['title'],
                    'slug' => $item['slug'],
                    'excerpt' => $item['excerpt'],
                    'body' => $item['body'],
                    'cover_image_path' => $coverPath,
                    'cover_image_alt' => $item['cover_image_alt'],
                    'category' => $item['category'],
                    'author_id' => null,
                    'created_by' => null,
                    'status' => $item['status'] ?? 'draft',
                    'seo_title' => $item['seo_title'],
                    'meta_description' => $item['meta_description'],
                    'canonical_url' => $item['canonical_url'],
                    'published_at' => ($item['status'] ?? 'draft') === 'published'
                        ? Carbon::parse($item['published_at'])->setTimezone(config('app.timezone'))
                        : null,
                ]);

                $inserted++;
            }
        });

        $this->command?->info("Knowledge article import complete: {$inserted} inserted; {$skipped} existing slugs left unchanged.");
    }

    private function validatePayload(mixed $payload): void
    {
        if (! is_array($payload) || ($payload['schema_version'] ?? null) !== 1 || ! is_array($payload['public_author'] ?? null) || ! is_array($payload['articles'] ?? null)) {
            throw new RuntimeException('The approved knowledge article import file has an unsupported structure.');
        }

        $expectedAuthor = config('knowledge.public_author');
        if (($payload['public_author']['name'] ?? null) !== ($expectedAuthor['name'] ?? null)
            || ($payload['public_author']['linkedin_url'] ?? null) !== ($expectedAuthor['linkedin_url'] ?? null)) {
            throw new RuntimeException('The public author in the import file does not match the configured public author.');
        }

        $slugs = array_column($payload['articles'], 'slug');
        sort($slugs);
        $expected = self::EXPECTED_SLUGS;
        sort($expected);
        if ($slugs !== $expected || count($payload['articles']) !== count(self::EXPECTED_SLUGS)) {
            throw new RuntimeException('The import must contain exactly the twelve approved knowledge article slugs.');
        }

        $categories = array_keys(config('knowledge.categories', []));
        foreach ($payload['articles'] as $item) {
            $required = ['slug', 'title', 'excerpt', 'body', 'cover_image_path', 'cover_image_alt', 'cover_sha256', 'category', 'seo_title', 'meta_description', 'canonical_url'];
            foreach ($required as $key) {
                if (! array_key_exists($key, $item)) {
                    throw new RuntimeException("The article import is missing an approved field: {$key}");
                }
            }

            if (! in_array($item['category'], $categories, true)
                || ! preg_match('/^[a-f0-9]{64}$/', (string) $item['cover_sha256'])
                || ! str_starts_with((string) $item['cover_image_path'], 'knowledge-preview/covers/')
                || ($item['canonical_url'] !== null && ! is_string($item['canonical_url']))) {
                throw new RuntimeException("The article import contains an invalid category, cover or canonical value: {$item['slug']}");
            }

            $status = $item['status'] ?? 'draft';
            if (! in_array($status, ['draft', 'published'], true)) {
                throw new RuntimeException("The article import contains an invalid status: {$item['slug']}");
            }

            if ($status === 'published') {
                $publishedAt = $item['published_at'] ?? null;
                if (! in_array($item['slug'], self::APPROVED_PUBLISHED_SLUGS, true)
                    || ! is_string($publishedAt)
                    || ! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/D', $publishedAt)) {
                    throw new RuntimeException("The published article import has an unapproved slug or invalid publication date: {$item['slug']}");
                }

                try {
                    Carbon::parse($publishedAt);
                } catch (Throwable $exception) {
                    throw new RuntimeException("A published article import needs a valid publication date: {$item['slug']}", previous: $exception);
                }
            }
        }
    }
}
