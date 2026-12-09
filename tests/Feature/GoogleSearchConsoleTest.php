<?php

use App\Models\Competition;
use App\Models\User;

it('lets a platform administrator save, update and remove the Google verification code', function () {
    $organizer = User::factory()->create(['role' => 'Platform Admin']);

    $this->actingAs($organizer)->get(route('profile.edit'))->assertOk()
        ->assertSee('الربط مع Google Search Console');

    $this->actingAs($organizer)->put(route('profile.google-search-console.update'), ['google_search_console_code' => 'gsc_Audit-123'])
        ->assertRedirect(route('profile.edit'));
    $this->assertDatabaseHas('settings', ['key' => 'google.search_console_verification', 'value' => 'gsc_Audit-123']);
    $this->get('/')->assertOk()->assertSee('<meta name="google-site-verification" content="gsc_Audit-123">', false);

    $this->put(route('profile.google-search-console.update'), ['google_search_console_code' => 'updated_456'])->assertRedirect();
    $this->get(route('profile.edit'))->assertSee('updated_456');
    $this->get('/')->assertSee('<meta name="google-site-verification" content="updated_456">', false);

    $this->put(route('profile.google-search-console.update'), ['google_search_console_code' => ''])->assertRedirect();
    $this->assertDatabaseHas('settings', ['key' => 'google.search_console_verification', 'value' => '']);
    $this->get('/')->assertDontSee('google-site-verification', false);
});

it('validates Google verification codes and protects the update route', function () {
    $organizer = User::factory()->create(['role' => 'Platform Admin']);

    $this->actingAs($organizer)->from(route('profile.edit'))
        ->put(route('profile.google-search-console.update'), ['google_search_console_code' => '<script>alert(1)</script>'])
        ->assertSessionHasErrors('google_search_console_code');
    $this->assertDatabaseMissing('settings', ['key' => 'google.search_console_verification']);

    auth()->logout();
    $this->put(route('profile.google-search-console.update'), ['google_search_console_code' => 'valid_code'])->assertRedirect(route('login'));
});

it('denies organizers access to the global verification setting', function () {
    $organizer = User::factory()->create(['role' => 'User']);
    $this->actingAs($organizer)->get(route('profile.edit'))->assertOk()->assertDontSee('الربط مع Google Search Console');
    $this->put(route('profile.google-search-console.update'), ['google_search_console_code' => 'unauthorized'])->assertForbidden();
    $this->assertDatabaseMissing('settings', ['key' => 'google.search_console_verification', 'value' => 'unauthorized']);
});

it('serves crawl guidance and an XML sitemap limited to eligible public competition pages', function () {
    app()->detectEnvironment(fn () => 'production');
    config([
        'app.url' => 'https://hafez-seo-qa.dev',
        'seo.base_url' => 'https://hafez-seo-qa.dev',
        'seo.indexing_enabled' => true,
    ]);
    app('url')->forceRootUrl('https://hafez-seo-qa.dev');
    $this->withServerVariables([
        'HTTP_HOST' => 'hafez-seo-qa.dev',
        'SERVER_NAME' => 'hafez-seo-qa.dev',
        'HTTPS' => 'on',
    ]);

    $owner = User::factory()->create();
    $competition = Competition::create([
        'title' => 'Public searchable competition', 'competition_number' => 1,
        'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(),
        'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3),
        'location' => 'Center', 'status' => 'Open for Registration', 'created_by' => $owner->id,
        'publication_scope' => 'nationwide',
    ]);
    DB::table('competition_branches')->insert([
        'competition_id' => $competition->id, 'name' => 'Open level', 'memorization_amount' => 'جزء',
        'min_age' => 10, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $canonicalCompetitionUrl = rtrim(config('seo.base_url'), '/').'/competitions/'.$owner->username.'/1/register';
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /profile')->assertSee('/sitemap.xml');
    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.rtrim(config('seo.base_url'), '/').'/</loc>', false)
        ->assertSee('<loc>'.rtrim(config('seo.base_url'), '/').'/features/competition-management</loc>', false)
        ->assertSee('<loc>'.rtrim(config('seo.base_url'), '/').'/certificates/verify</loc>', false)
        ->assertDontSee('/certificates/verify/', false)
        ->assertSee($canonicalCompetitionUrl, false);
    $this->get('/')->assertSee('<link rel="canonical" href="'.rtrim(config('seo.base_url'), '/').'/">', false);
    $this->get(route('competitions.public-register-canonical', [$owner->username, 1]))
        ->assertSee('<link rel="canonical" href="'.$canonicalCompetitionUrl.'">', false);
});
