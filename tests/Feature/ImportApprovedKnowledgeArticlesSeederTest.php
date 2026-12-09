<?php

use App\Models\Article;
use App\Models\User;
use Database\Seeders\ImportApprovedKnowledgeArticlesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function prepareApprovedArticleCovers(): array
{
    Storage::fake('public');
    $payload = json_decode(file_get_contents(database_path('seeders/data/knowledge_articles.json')), true, flags: JSON_THROW_ON_ERROR);

    foreach ($payload['articles'] as $article) {
        $source = public_path($article['cover_image_path']);
        Storage::disk('public')->put($article['cover_image_path'], file_get_contents($source));
    }

    return $payload;
}

it('imports exactly ten public article records as drafts without users or publication dates', function () {
    prepareApprovedArticleCovers();
    $usersBefore = User::count();

    $this->seed(ImportApprovedKnowledgeArticlesSeeder::class);

    expect(Article::count())->toBe(10)
        ->and(Article::where('status', '!=', 'draft')->count())->toBe(0)
        ->and(Article::whereNotNull('published_at')->count())->toBe(0)
        ->and(Article::whereNotNull('author_id')->orWhereNotNull('created_by')->count())->toBe(0)
        ->and(User::count())->toBe($usersBefore);
});

it('is idempotent and never overwrites an existing article with the same slug', function () {
    $payload = prepareApprovedArticleCovers();
    $first = $payload['articles'][0];
    $existing = Article::create([
        'title' => 'Existing approved record',
        'slug' => $first['slug'],
        'body' => 'Preserve this content',
        'category' => $first['category'],
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);

    $this->seed(ImportApprovedKnowledgeArticlesSeeder::class);
    $this->seed(ImportApprovedKnowledgeArticlesSeeder::class);

    expect(Article::count())->toBe(10)
        ->and($existing->fresh()->title)->toBe('Existing approved record')
        ->and($existing->fresh()->body)->toBe('Preserve this content')
        ->and($existing->fresh()->status)->toBe('published')
        ->and($existing->fresh()->published_at)->not->toBeNull();
});

it('rolls back the entire import if a cover checksum is invalid', function () {
    $payload = prepareApprovedArticleCovers();
    $badCover = $payload['articles'][4]['cover_image_path'];
    Storage::disk('public')->put($badCover, 'different cover bytes');

    expect(fn () => $this->seed(ImportApprovedKnowledgeArticlesSeeder::class))
        ->toThrow(RuntimeException::class, 'A knowledge article cover is missing or has an unexpected checksum: '.$payload['articles'][4]['slug']);
    expect(Article::count())->toBe(0);
});
