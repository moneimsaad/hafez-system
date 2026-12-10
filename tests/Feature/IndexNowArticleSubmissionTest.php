<?php

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(RefreshDatabase::class);

function configureIndexNowTest(TestCase $test): void
{
    app()->detectEnvironment(fn () => 'production');
    Config::set([
        'app.url' => 'https://hafez-seo-qa.dev',
        'seo.base_url' => 'https://hafez-seo-qa.dev',
        'seo.indexing_enabled' => true,
        'services.indexnow.key' => 'qa-key-1234567890',
    ]);
    app('url')->forceRootUrl('https://hafez-seo-qa.dev');
    $test->withServerVariables([
        'HTTP_HOST' => 'hafez-seo-qa.dev',
        'SERVER_NAME' => 'hafez-seo-qa.dev',
        'HTTPS' => 'on',
    ]);
}

function indexNowArticlePayload(string $slug, string $status = 'published'): array
{
    return [
        'title' => 'دليل إدارة المسابقة',
        'slug' => $slug,
        'excerpt' => 'مقدمة عملية لتنظيم العمل.',
        'body' => "## التخطيط\n\nمحتوى إرشادي.\n\n## التنفيذ\n\nخطوات واضحة.",
        'category' => 'competition-organization',
        'status' => $status,
        'seo_title' => 'دليل إدارة المسابقة',
        'meta_description' => 'خطوات عملية لإدارة المسابقة.',
    ];
}

test('IndexNow key endpoint serves only the configured key while public indexing is enabled', function () {
    configureIndexNowTest($this);
    Http::preventStrayRequests();

    $this->get('/indexnow/qa-key-1234567890.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSeeText('qa-key-1234567890');

    $this->get('/indexnow/wrong-key-123456.txt')->assertNotFound();

    Config::set('seo.indexing_enabled', false);
    $this->get('/indexnow/qa-key-1234567890.txt')->assertNotFound();
});

test('publishing an article submits only its canonical public URL and does not include personal data', function () {
    configureIndexNowTest($this);
    Http::preventStrayRequests();
    Http::fake(['https://api.indexnow.org/indexnow' => Http::response([], 200)]);
    $this->withoutMiddleware(PreventRequestForgery::class);
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);

    $this->actingAs($admin)->post(route('platform-admin.articles.store'), [
        ...indexNowArticlePayload('indexnow-published-guide'),
        'author_id' => $admin->id,
    ])->assertRedirect();

    Http::assertSent(function ($request) use ($admin): bool {
        $data = $request->data();

        return $request->url() === 'https://api.indexnow.org/indexnow'
            && $data['host'] === 'hafez-seo-qa.dev'
            && $data['key'] === 'qa-key-1234567890'
            && $data['keyLocation'] === 'https://hafez-seo-qa.dev/indexnow/qa-key-1234567890.txt'
            && $data['urlList'] === ['https://hafez-seo-qa.dev/knowledge/indexnow-published-guide']
            && ! str_contains(json_encode($data), $admin->email);
    });
    Http::assertSentCount(1);
});

test('published article slug changes notify both old and new URLs and unpublishing notifies the retired URL', function () {
    configureIndexNowTest($this);
    Http::preventStrayRequests();
    Http::fake(['https://api.indexnow.org/indexnow' => Http::response([], 202)]);
    $this->withoutMiddleware(PreventRequestForgery::class);
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $article = Article::query()->create([
        ...indexNowArticlePayload('indexnow-old-guide'),
        'author_id' => $admin->id,
        'created_by' => $admin->id,
        'published_at' => now()->subDay(),
    ]);

    $this->actingAs($admin)->put(route('platform-admin.articles.update', $article), [
        ...indexNowArticlePayload('indexnow-new-guide'),
        'author_id' => $admin->id,
    ])->assertRedirect();

    Http::assertSent(fn ($request): bool => $request->data()['urlList'] === [
        'https://hafez-seo-qa.dev/knowledge/indexnow-old-guide',
        'https://hafez-seo-qa.dev/knowledge/indexnow-new-guide',
    ]);
    Http::assertSentCount(1);

    Http::fake(['https://api.indexnow.org/indexnow' => Http::response([], 200)]);
    $article->refresh();
    $this->put(route('platform-admin.articles.update', $article), [
        ...indexNowArticlePayload('indexnow-new-guide', 'draft'),
        'author_id' => $admin->id,
    ])->assertRedirect();

    Http::assertSent(fn ($request): bool => $request->data()['urlList'] === [
        'https://hafez-seo-qa.dev/knowledge/indexnow-new-guide',
    ]);
});

test('unchanged published articles are not resubmitted and IndexNow failure does not block saving', function () {
    configureIndexNowTest($this);
    Http::preventStrayRequests();
    Http::fake(['https://api.indexnow.org/indexnow' => Http::response([], 202)]);
    $this->withoutMiddleware(PreventRequestForgery::class);
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $data = indexNowArticlePayload('indexnow-stable-guide');
    $article = Article::query()->create([
        ...$data,
        'author_id' => $admin->id,
        'created_by' => $admin->id,
        'published_at' => now()->subDay(),
    ]);

    $this->actingAs($admin)->put(route('platform-admin.articles.update', $article), [
        ...$data,
        'author_id' => $admin->id,
    ])->assertRedirect();
    Http::assertNothingSent();

    Http::fake(['https://api.indexnow.org/indexnow' => Http::response([], 503)]);
    $this->put(route('platform-admin.articles.update', $article), [
        ...$data,
        'body' => $data['body']."\n\nإضافة تحريرية.",
        'author_id' => $admin->id,
    ])->assertRedirect();

    Http::assertSent(fn ($request): bool => $request->data()['urlList'] === [
        'https://hafez-seo-qa.dev/knowledge/indexnow-stable-guide',
    ]);
    expect($article->fresh()->body)->toContain('إضافة تحريرية.');
});

test('draft changes and missing or invalid keys make no IndexNow requests', function () {
    configureIndexNowTest($this);
    Http::preventStrayRequests();
    Http::fake();
    $this->withoutMiddleware(PreventRequestForgery::class);
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);

    $this->actingAs($admin)->post(route('platform-admin.articles.store'), indexNowArticlePayload('indexnow-valid-key-draft', 'draft'))
        ->assertRedirect();
    Http::assertNothingSent();

    Config::set('services.indexnow.key', 'short');
    $this->actingAs($admin)->post(route('platform-admin.articles.store'), indexNowArticlePayload('indexnow-draft', 'draft'))
        ->assertRedirect();
    Http::assertNothingSent();

    Config::set('services.indexnow.key', null);
    $this->post(route('platform-admin.articles.store'), indexNowArticlePayload('indexnow-draft-2', 'draft'))
        ->assertRedirect();
    Http::assertNothingSent();
});
