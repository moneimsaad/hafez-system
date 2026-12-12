<?php

use App\Models\Article;
use App\Models\User;
use App\Services\ArticleAuthorPresenter;
use App\Services\ArticleMarkdownRenderer;
use Database\Seeders\SeoArticleDraftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(RefreshDatabase::class);

function useSeoProductionHost(TestCase $test): void
{
    app()->detectEnvironment(fn () => 'production');
    Config::set([
        'app.url' => 'https://hafez-seo-qa.dev',
        'seo.base_url' => 'https://hafez-seo-qa.dev',
        'seo.indexing_enabled' => true,
    ]);
    app('url')->forceRootUrl('https://hafez-seo-qa.dev');
    $test->withServerVariables([
        'HTTP_HOST' => 'hafez-seo-qa.dev',
        'SERVER_NAME' => 'hafez-seo-qa.dev',
        'HTTPS' => 'on',
    ]);
}

test('public SEO pages use the configured canonical domain and expose structured data', function () {
    useSeoProductionHost($this);

    $this->get('/')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="https://hafez-seo-qa.dev/">', false)
        ->assertSee('"@type":"Organization"', false)
        ->assertSee('"@type":"WebSite"', false)
        ->assertDontSee('<title>سيستم حافظ | إدارة مسابقات حفظ القرآن الكريم</title><title>', false);

    $this->get('/features/certificates')
        ->assertOk()
        ->assertSee('<meta name="robots" content="index,follow">', false)
        ->assertSee('https://hafez-seo-qa.dev/features/certificates', false);

    foreach (['competition-management', 'registration', 'judging', 'results-reports'] as $feature) {
        $this->get('/features/'.$feature)->assertOk();
    }

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('https://hafez-seo-qa.dev/features/competition-management', false)
        ->assertDontSee('127.0.0.1', false);
});

test('landing page exposes the primary navigation through an accessible mobile collapse control', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-bs-target="#homeHeaderNav"', false)
        ->assertSee('aria-controls="homeHeaderNav"', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('id="homeHeaderNav"', false)
        ->assertSee('تصفح المسابقات', false)
        ->assertSee('إدارة المسابقات', false)
        ->assertSee('مركز المعرفة', false)
        ->assertSee('متابعة التسجيل', false)
        ->assertSee('التحقق من شهادة', false);
});

test('development pages and crawler feeds remain non-indexable', function () {
    Config::set([
        'seo.base_url' => 'https://hafez-seo-qa.dev',
        'seo.indexing_enabled' => true,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex,follow">', false)
        ->assertDontSee('"@type":"Organization"', false);
    $this->get('/features/registration')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, follow')
        ->assertSee('<meta name="robots" content="noindex,follow">', false);
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertDontSee('https://hafez-seo-qa.dev/', false);
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /', false);
});

test('public registration form emits a single contextual page title', function () {
    $response = $this->get('/registrations/create')->assertOk();

    expect(substr_count($response->getContent(), '<title>'))->toBe(1);
    $response->assertSee('<title>تسجيل متسابق في مسابقة قرآنية | سيستم حافظ</title>', false);
});

test('authentication pages use contextual titles while remaining excluded from indexing', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('<title>تسجيل الدخول إلى حساب المنظم | سيستم حافظ</title>', false)
        ->assertSee('<meta name="robots" content="noindex,follow">', false);

    $this->get('/organizer/register')
        ->assertOk()
        ->assertSee('<title>إنشاء حساب منظم | سيستم حافظ</title>', false)
        ->assertSee('<meta name="robots" content="noindex,follow">', false);
});

test('public landing copy avoids unsupported numerical and outcome guarantees', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('نظّم مسابقتك القرآنية من التسجيل', false)
        ->assertSee('استقبل الطلبات وتابع حالتها في سجلات المسابقة', false)
        ->assertSee('راجع الترتيب واعتمد النتائج وفق إجراءات الجهة', false)
        ->assertSee('أصدر شهادات المستحقين بعد اعتماد النتائج', false)
        ->assertDontSee('3 جهات × 1000 طالب', false)
        ->assertDontSee('اعتمد النتائج بضغطة', false)
        ->assertDontSee('أصدر شهادات لجميع المشاركين', false)
        ->assertDontSee('بدل الأوراق', false)
        ->assertDontSee('دون أوراق', false)
        ->assertDontSee('مجاناً', false);
});

test('SEO draft seeder creates ten complete drafts on a clean database without replacing published articles', function () {
    $published = Article::query()->create([
        'title' => 'مقال معتمد',
        'slug' => 'planning-quran-memorization-competition',
        'body' => 'مقال معتمد لن يستبدله إعداد المسودات.',
        'category' => 'competition-organization',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->seed(SeoArticleDraftSeeder::class);

    $this->assertSame(10, Article::query()->count());
    $this->assertSame(9, Article::query()->where('status', 'draft')->count());
    $this->assertTrue(Article::query()->where('status', 'draft')->get()->every->isSubstantiveForIndexing());
    $this->assertSame('مقال معتمد لن يستبدله إعداد المسودات.', $published->fresh()->body);

    $draftBody = Article::query()->where('status', 'draft')->firstOrFail()->body;
    $this->seed(SeoArticleDraftSeeder::class);

    $this->assertSame(10, Article::query()->count());
    $this->assertSame($draftBody, Article::query()->where('status', 'draft')->firstOrFail()->body);
    $this->assertSame('مقال معتمد لن يستبدله إعداد المسودات.', $published->fresh()->body);
});

test('SEO draft seeder creates ten distinct drafts from an empty database', function () {
    $this->seed(SeoArticleDraftSeeder::class);

    $drafts = Article::query()->where('status', 'draft')->get();

    $this->assertCount(10, $drafts);
    $this->assertTrue($drafts->every->isSubstantiveForIndexing());
    $this->assertSame(10, $drafts->pluck('slug')->unique()->count());
});

test('knowledge search pages are noindex and drafts never appear publicly or in sitemap', function () {
    Article::query()->create([
        'title' => 'دليل تجريبي', 'slug' => 'test-draft', 'body' => 'محتوى', 'category' => 'competition-organization', 'status' => 'draft',
    ]);

    $this->get('/knowledge?q=دليل')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, follow')
        ->assertSee('<meta name="robots" content="noindex,follow">', false);

    $this->get('/knowledge/test-draft')->assertNotFound();
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('test-draft');
});

test('isolated article previews show the public author and matching Article structured data without a user account', function () {
    useSeoProductionHost($this);

    Config::set('knowledge.preview_mode', true);
    Config::set('knowledge.public_author.name', 'منعم سعد');
    Config::set('knowledge.public_author.linkedin_url', 'https://www.linkedin.com/in/moneimbadr/');
    Config::set('knowledge.public_author.article_slugs', ['planning-quran-memorization-competition']);

    $body = "## مراجعة أولى\n\n".str_repeat('محتوى توضيحي للاختبار. ', 130)."\n\n## مراجعة ثانية\n\nانتهى المثال.";
    Article::query()->create([
        'title' => 'دليل معاينة الكاتب', 'slug' => 'planning-quran-memorization-competition',
        'body' => $body, 'category' => 'competition-organization', 'status' => 'published',
        'published_at' => now()->subDay(),
    ]);

    $this->get('/knowledge/planning-quran-memorization-competition')
        ->assertOk()
        ->assertSee('بقلم <a href="https://www.linkedin.com/in/moneimbadr/" target="_blank" rel="noopener noreferrer">منعم سعد</a>', false)
        ->assertSee('"author":{"@type":"Person","name":"منعم سعد","url":"https://www.linkedin.com/in/moneimbadr/"}', false);

    $this->assertDatabaseMissing('users', ['name' => 'منعم سعد']);
});

test('the three reviewed R4 articles use the approved public author without an internal account link', function () {
    $presenter = app(ArticleAuthorPresenter::class);
    $expected = [
        'competition-day-operations',
        'participant-data-minimization',
        'post-competition-archive',
    ];

    foreach ($expected as $slug) {
        $author = $presenter->forArticle(new Article(['slug' => $slug]));

        expect($author)->toBe([
            'name' => 'منعم سعد',
            'linkedin_url' => 'https://www.linkedin.com/in/moneimbadr/',
        ]);
    }
});

test('preview author LinkedIn link is omitted when missing or outside the confirmed HTTPS LinkedIn profile format', function () {
    Config::set('knowledge.preview_mode', true);
    Config::set('knowledge.public_author.name', 'منعم سعد');
    Config::set('knowledge.public_author.article_slugs', ['planning-quran-memorization-competition']);

    $body = "## مراجعة أولى\n\n".str_repeat('محتوى توضيحي للاختبار. ', 130)."\n\n## مراجعة ثانية\n\nانتهى المثال.";
    Article::query()->create([
        'title' => 'دليل معاينة الكاتب', 'slug' => 'planning-quran-memorization-competition',
        'body' => $body, 'category' => 'competition-organization', 'status' => 'published',
        'published_at' => now()->subDay(),
    ]);

    foreach ([null, 'http://www.linkedin.com/in/moneimbadr/', 'https://linkedin.example/in/moneimbadr/', 'https://www.linkedin.com/company/hafez/'] as $url) {
        Config::set('knowledge.public_author.linkedin_url', $url);

        $this->get('/knowledge/planning-quran-memorization-competition')
            ->assertOk()
            ->assertSee('بقلم منعم سعد')
            ->assertDontSee('بقلم <a href="https://www.linkedin.com/', false)
            ->assertDontSee('"url":"https://www.linkedin.com/', false);
    }
});

test('public author is limited to configured local articles independent of preview publish mode', function () {
    useSeoProductionHost($this);

    Config::set('knowledge.preview_mode', false);
    Config::set('knowledge.public_author.name', 'منعم سعد');
    Config::set('knowledge.public_author.linkedin_url', 'https://www.linkedin.com/in/moneimbadr/');
    Config::set('knowledge.public_author.article_slugs', ['planning-quran-memorization-competition']);

    $body = "## القسم الأول\n\n".str_repeat('محتوى عملي للمنظمين والمراجعة قبل النشر. ', 90)."\n\n## القسم الثاني\n\nخاتمة موجزة.";
    Article::query()->create([
        'title' => 'دليل معاينة الكاتب', 'slug' => 'planning-quran-memorization-competition',
        'body' => $body, 'category' => 'competition-organization', 'status' => 'published',
        'published_at' => now()->subDay(),
    ]);

    $this->get('/knowledge/planning-quran-memorization-competition')
        ->assertOk()
        ->assertSee('بقلم')
        ->assertSee('منعم سعد')
        ->assertSee('href="https://www.linkedin.com/in/moneimbadr/"', false)
        ->assertSee('"name":"منعم سعد"', false)
        ->assertSee('"url":"https://www.linkedin.com/in/moneimbadr/"', false);

    Article::query()->create([
        'title' => 'مقال غير معتمد للكاتب', 'slug' => 'unlisted-author-article',
        'body' => 'محتوى إرشادي.', 'category' => 'competition-organization', 'status' => 'published',
        'published_at' => now()->subDay(),
    ]);

    $this->get('/knowledge/unlisted-author-article')
        ->assertOk()
        ->assertDontSee('منعم سعد')
        ->assertDontSee('بقلم <a href="https://www.linkedin.com/in/moneimbadr/', false)
        ->assertDontSee('"author":{"@type":"Person","name":"منعم سعد","url":"https://www.linkedin.com/in/moneimbadr/"}', false);
});

test('empty knowledge archive is noindex and excluded from sitemap until published content exists', function () {
    useSeoProductionHost($this);

    $this->get('/knowledge')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, follow')
        ->assertSee('<meta name="robots" content="noindex,follow">', false)
        ->assertSee('https://hafez-seo-qa.dev/knowledge', false)
        ->assertSee('<h1 id="knowledge-title">دليلك لتنظيم مسابقات حفظ القرآن الكريم</h1>', false)
        ->assertSee('معرفة عملية، ومسابقات أكثر تنظيمًا.')
        ->assertDontSee('knowledge-query')
        ->assertDontSee('knowledge-category');
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('https://hafez-seo-qa.dev/knowledge', false);

    $article = Article::query()->create([
        'title' => 'دليل عملي', 'slug' => 'published-guide', 'body' => 'محتوى عملي',
        'category' => 'competition-organization', 'status' => 'published', 'published_at' => now()->subMinute(),
    ]);

    $this->get('/knowledge')->assertHeader('X-Robots-Tag', 'noindex, follow');
    $this->get('/knowledge/published-guide')->assertHeader('X-Robots-Tag', 'noindex, follow');
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('https://hafez-seo-qa.dev/knowledge', false)->assertDontSee('published-guide');

    $sections = implode("\n", array_map(fn (int $number): string => 'الخطوة '.$number.': راجع الشروط المسجلة، ثم تحقق من الطلب والقرار، واكتب المسؤول عن المراجعة والإجراء التالي بوضوح.', range(1, 30)));
    $article->update(['body' => "## خطوات المراجعة\n\n{$sections}\n\n## التحقق النهائي\n\nراجع السجلات مع المسؤول قبل الإعلان."]);

    $this->get('/knowledge')
        ->assertHeader('X-Robots-Tag', 'index, follow')
        ->assertSee('دليل عملي')
        ->assertSee('<strong>1</strong>', false)
        ->assertSee('دليل منشور')
        ->assertSee('knowledge-query')
        ->assertSee('knowledge-category')
        ->assertSee('<time datetime=', false)
        ->assertSee('اقرأ الدليل');
    $this->get('/knowledge?q=no-such-article-93821')
        ->assertHeader('X-Robots-Tag', 'noindex, follow')
        ->assertSee('<strong>1</strong>', false)
        ->assertSee('دليل منشور')
        ->assertSee('لم نعثر على دليل بهذه الكلمات');
    $this->get('/knowledge/published-guide')->assertHeader('X-Robots-Tag', 'index, follow');
    $this->get('/sitemap.xml')->assertOk()->assertSee('https://hafez-seo-qa.dev/knowledge', false)->assertSee('https://hafez-seo-qa.dev/knowledge/published-guide', false);

    $article->update(['status' => 'draft']);
    $this->get('/knowledge')->assertHeader('X-Robots-Tag', 'noindex, follow');
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('https://hafez-seo-qa.dev/knowledge', false)->assertDontSee('published-guide');
});

test('long public knowledge articles have anchored contents, real author metadata only, and related links', function () {
    useSeoProductionHost($this);

    $paragraph = str_repeat('هذا شرح عملي يساعد فريق التنظيم على مراجعة الخطوات وتوثيق القرار والتأكد من وضوح المسؤولية قبل الانتقال إلى المرحلة التالية. ', 12);
    $sections = collect(range(1, 6))->map(fn (int $number): string => "## عنوان القسم {$number}\n\n{$paragraph}")->implode("\n\n");
    $article = Article::query()->create([
        'title' => 'دليل طويل للمراجعة',
        'slug' => 'long-review-guide',
        'excerpt' => 'وصف يشرح قيمة الدليل.',
        'body' => $sections,
        'category' => 'competition-organization',
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);
    Article::query()->create([
        'title' => 'دليل مرتبط',
        'slug' => 'related-review-guide',
        'excerpt' => 'مادة أخرى مفيدة.',
        'body' => '## قسم أول\n\nمحتوى موجز.',
        'category' => 'competition-organization',
        'status' => 'published',
        'published_at' => now()->subHours(2),
    ]);

    $this->get('/knowledge/'.$article->slug)
        ->assertOk()
        ->assertSee('<meta name="robots" content="index,follow">', false)
        ->assertSee('knowledge-section-1', false)
        ->assertSee('في هذا الدليل')
        ->assertSee('أدلة أخرى قد تفيدك')
        ->assertSee('دليل مرتبط')
        ->assertSee('حوّل خطوات التنظيم إلى عمل أوضح')
        ->assertDontSee('بقلم ');

    config(['knowledge.preview_mode' => true]);

    $this->get('/knowledge/'.$article->slug)
        ->assertSee('نسخة معاينة معزولة')
        ->assertSee('تاريخ معاينة');
});

test('Platform Admin can keep an article as a draft and preview it privately', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $article = Article::query()->create([
        'title' => 'دليل إدارة المسابقة',
        'slug' => 'competition-guide-draft',
        'excerpt' => 'مقدمة قصيرة',
        'body' => "## خطوات الإعداد\n\nنص الدليل.",
        'category' => 'competition-organization',
        'status' => 'draft',
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)->get(route('platform-admin.articles.index'))->assertOk();
    $this->actingAs($admin)->get(route('platform-admin.articles.preview', $article))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<meta name="robots" content="noindex,nofollow">', false)
        ->assertSee('معاينة داخلية — المقال غير منشور');

    $this->get('/knowledge/competition-guide-draft')->assertNotFound();
});

test('article CMS publication creates an old-slug redirect and retired articles return 410', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $articleData = [
        'title' => 'إدارة مسابقة إلكترونيًا',
        'slug' => 'online-competition-guide',
        'excerpt' => 'دليل عملي لإدارة المسابقة.',
        'body' => "## إعداد المسابقة\n\nشرح الخطوات.",
        'category' => 'competition-organization',
        'author_id' => $admin->id,
        'status' => 'published',
    ];

    $this->actingAs($admin)->post(route('platform-admin.articles.store'), $articleData)->assertRedirect();
    $article = Article::query()->where('slug', $articleData['slug'])->firstOrFail();
    $this->get('/knowledge/'.$article->slug)->assertOk()->assertSee('data-analytics-article-view="online-competition-guide"', false);

    $updated = [...$articleData, 'slug' => 'updated-competition-guide'];
    $this->put(route('platform-admin.articles.update', $article), $updated)->assertRedirect();
    $this->assertDatabaseHas('article_slug_redirects', ['old_slug' => 'online-competition-guide', 'article_id' => $article->id]);
    $this->get('/knowledge/online-competition-guide')
        ->assertStatus(301)
        ->assertRedirect('/knowledge/updated-competition-guide');

    $this->put(route('platform-admin.articles.update', $article), [...$updated, 'status' => 'draft'])->assertRedirect();
    $this->get('/knowledge/updated-competition-guide')->assertStatus(410);
    $this->actingAs($admin)->delete(route('platform-admin.articles.destroy', $article))->assertSessionHasErrors('article');
});

test('organizers cannot access the Platform Admin article CMS', function () {
    $organizer = User::factory()->create(['role' => 'User', 'status' => 'active']);

    $this->actingAs($organizer)->get(route('platform-admin.articles.index'))->assertForbidden();
});

test('organizers are denied every article CMS read and write action', function () {
    $organizer = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $article = Article::query()->create([
        'title' => 'مسودة محمية', 'slug' => 'protected-draft', 'body' => 'محتوى',
        'category' => 'competition-organization', 'status' => 'draft',
    ]);
    $data = [
        'title' => 'محاولة غير مصرح بها', 'slug' => 'unauthorized-edit', 'body' => 'محتوى',
        'category' => 'competition-organization', 'status' => 'draft',
    ];

    $this->actingAs($organizer)->get(route('platform-admin.articles.index'))->assertForbidden();
    $this->actingAs($organizer)->get(route('platform-admin.articles.create'))->assertForbidden();
    $this->actingAs($organizer)->get(route('platform-admin.articles.edit', $article))->assertForbidden();
    $this->actingAs($organizer)->get(route('platform-admin.articles.preview', $article))->assertForbidden();
    $this->actingAs($organizer)->post(route('platform-admin.articles.store'), $data)->assertForbidden();
    $this->actingAs($organizer)->put(route('platform-admin.articles.update', $article), $data)->assertForbidden();
    $this->actingAs($organizer)->delete(route('platform-admin.articles.destroy', $article))->assertForbidden();
});

test('uploaded cover images require alt text on create and replacement, and the saved image remains available', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $base = [
        'title' => 'دليل الصورة', 'slug' => 'guide-with-cover', 'body' => 'محتوى الدليل',
        'category' => 'competition-organization', 'status' => 'draft',
    ];

    $this->actingAs($admin)->post(route('platform-admin.articles.store'), [...$base, 'cover_image' => UploadedFile::fake()->image('cover.jpg')])
        ->assertSessionHasErrors('cover_image_alt');
    $this->assertDatabaseMissing('articles', ['slug' => 'guide-with-cover']);
    expect(Storage::disk('public')->allFiles('knowledge-covers'))->toBeEmpty();

    $this->actingAs($admin)->post(route('platform-admin.articles.store'), [...$base, 'cover_image' => UploadedFile::fake()->image('cover.jpg'), 'cover_image_alt' => 'متسابق يراجع جدول المسابقة'])
        ->assertRedirect();
    $article = Article::query()->where('slug', 'guide-with-cover')->firstOrFail();
    expect(Storage::disk('public')->exists($article->cover_image_path))->toBeTrue();

    $this->actingAs($admin)->put(route('platform-admin.articles.update', $article), [...$base, 'cover_image' => UploadedFile::fake()->image('replacement.png')])
        ->assertSessionHasErrors('cover_image_alt');
    $this->assertDatabaseHas('articles', ['id' => $article->id, 'cover_image_path' => $article->cover_image_path]);

    $this->actingAs($admin)->put(route('platform-admin.articles.update', $article), [...$base, 'cover_image' => UploadedFile::fake()->image('replacement.png'), 'cover_image_alt' => 'فريق ينسق مواعيد الاختبارات'])
        ->assertRedirect();
    $article->refresh();
    expect(Storage::disk('public')->exists($article->cover_image_path))->toBeTrue()
        ->and($article->cover_image_alt)->toBe('فريق ينسق مواعيد الاختبارات');

    $this->actingAs($admin)->put(route('platform-admin.articles.update', $article), [
        ...$base,
        'body' => 'تحديث يحافظ على الصورة الحالية.',
    ])->assertRedirect();
    expect($article->fresh()->cover_image_alt)->toBe('فريق ينسق مواعيد الاختبارات');
});

test('cover uploads reject unsupported MIME types and files over two megabytes', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $base = [
        'title' => 'اختبار ملف الغلاف', 'slug' => 'invalid-cover-test', 'body' => 'محتوى المسودة',
        'category' => 'competition-organization', 'status' => 'draft', 'cover_image_alt' => 'وصف صورة الاختبار',
    ];

    $this->actingAs($admin)->post(route('platform-admin.articles.store'), [...$base, 'cover_image' => UploadedFile::fake()->create('cover.svg', 100, 'image/svg+xml')])
        ->assertSessionHasErrors('cover_image');
    $this->actingAs($admin)->post(route('platform-admin.articles.store'), [...$base, 'slug' => 'oversized-cover-test', 'cover_image' => UploadedFile::fake()->image('large.jpg')->size(2049)])
        ->assertSessionHasErrors('cover_image');

    $this->assertDatabaseMissing('articles', ['slug' => 'invalid-cover-test']);
    $this->assertDatabaseMissing('articles', ['slug' => 'oversized-cover-test']);
});

test('Platform Admin can delete an unpublished draft and its uploaded cover file', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    Storage::disk('public')->put('knowledge-covers/delete-test.png', 'synthetic test image');
    $article = Article::query()->create([
        'title' => 'مسودة للحذف', 'slug' => 'draft-delete-test', 'body' => 'محتوى',
        'category' => 'competition-organization', 'status' => 'draft',
        'cover_image_path' => 'knowledge-covers/delete-test.png', 'cover_image_alt' => 'صورة اصطناعية',
    ]);

    $this->actingAs($admin)->delete(route('platform-admin.articles.destroy', $article))->assertRedirect(route('platform-admin.articles.index'));

    $this->assertDatabaseMissing('articles', ['id' => $article->id]);
    expect(Storage::disk('public')->exists('knowledge-covers/delete-test.png'))->toBeFalse();
});

test('article Markdown renderer strips HTML and unsafe links', function () {
    $html = app(ArticleMarkdownRenderer::class)->render("<script>alert(1)</script>\n\n[رابط](javascript:alert(1))");

    expect($html)->not->toContain('<script>')
        ->and($html)->not->toContain('href="javascript:');
});

test('article Markdown renderer converts tables to semantic HTML while keeping raw HTML disabled', function () {
    $markdown = "| القرار | المسؤول |\n|---|---|\n| مراجعة التسجيل | المنظم |\n\n<script>alert(1)</script>";
    $html = app(ArticleMarkdownRenderer::class)->render($markdown);

    expect($html)->toContain('<table class="knowledge-markdown-table" role="table">')
        ->and($html)->toContain('<thead role="rowgroup" class="knowledge-table__head">')
        ->and($html)->toContain('<th scope="col" role="columnheader">القرار</th>')
        ->and($html)->toContain('<td role="cell" data-label="القرار">مراجعة التسجيل</td>')
        ->and($html)->not->toContain('<script>');
});

test('article Markdown renderer only emits existing images inside the knowledge cover directory', function () {
    Storage::fake('public');
    Storage::disk('public')->put('knowledge-covers/guide-image.webp', 'synthetic image bytes');

    $renderer = app(ArticleMarkdownRenderer::class);
    $safe = $renderer->render('![صورة توضيحية](/storage/knowledge-covers/guide-image.webp)');
    expect($safe)->toContain('src="/storage/knowledge-covers/guide-image.webp"');

    foreach ([
        '![تجاوز](/storage/knowledge-covers/../../brand/hafez-community-mark.png)',
        '![مشفر](/storage/knowledge-covers/%2e%2e/%2e%2e/brand/hafez-community-mark.png)',
        '![مضيف خارجي](https://example.test/cover.png)',
        '![ملف غير موجود](/storage/knowledge-covers/missing.png)',
    ] as $markdown) {
        $html = $renderer->render($markdown);
        expect($html)->not->toContain('<img')
            ->and($html)->not->toContain('src=');
    }
});

test('development knowledge pages stay noindex and development robots and sitemap block crawler discovery', function () {
    Article::query()->create([
        'title' => 'دليل منشور محلي',
        'slug' => 'local-published-guide',
        'body' => "## القسم الأول\n\n".str_repeat('محتوى توضيحي محلي للمراجعة فقط. ', 90)."\n\n## القسم الثاني\n\nخاتمة محلية.",
        'category' => 'competition-organization',
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);

    $this->get('/knowledge')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, follow')
        ->assertSee('<meta name="robots" content="noindex,follow">', false);
    $this->get('/knowledge/local-published-guide')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, follow');
    $this->get('/sitemap.xml')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertDontSee('local-published-guide');
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /', false)->assertDontSee('Sitemap:');
});

test('configured public author allows a local CMS publish without linking an internal user account', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin', 'status' => 'active']);
    $article = Article::query()->create([
        'title' => 'الدليل العملي لتنظيم المسابقة',
        'slug' => 'planning-quran-memorization-competition',
        'excerpt' => 'خطوات عملية لتنظيم المسابقة ومراجعة مراحلها.',
        'body' => "## التخطيط\n\nمحتوى للمراجعة المحلية.\n\n## المراجعة\n\nتحقق من التفاصيل قبل النشر.",
        'category' => 'competition-organization',
        'status' => 'draft',
    ]);

    $this->actingAs($admin)->get(route('platform-admin.articles.index'))
        ->assertOk()
        ->assertSee('منعم سعد')
        ->assertSee('اسم عام، دون حساب مستخدم مرتبط');

    $this->actingAs($admin)->put(route('platform-admin.articles.update', $article), [
        'title' => $article->title,
        'slug' => $article->slug,
        'excerpt' => $article->excerpt,
        'body' => $article->body,
        'category' => $article->category,
        'status' => 'published',
        'seo_title' => 'دليل تنظيم مسابقة حفظ القرآن',
        'meta_description' => 'دليل عملي لمراحل التخطيط والتسجيل والمراجعة.',
        'cover_image_alt' => null,
    ])->assertRedirect(route('platform-admin.articles.edit', $article));

    $article->refresh();
    expect($article->status)->toBe('published')
        ->and($article->published_at)->not->toBeNull()
        ->and($article->author_id)->toBeNull();

    $this->actingAs($admin)->get(route('platform-admin.articles.index'))
        ->assertOk()
        ->assertSee('الحذف غير متاح')
        ->assertDontSee('حذف المسودة');

    $this->get('/knowledge/'.$article->slug)
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, follow')
        ->assertSee('بقلم <a href="https://www.linkedin.com/in/moneimbadr/" target="_blank" rel="noopener noreferrer">منعم سعد</a>', false);
});
