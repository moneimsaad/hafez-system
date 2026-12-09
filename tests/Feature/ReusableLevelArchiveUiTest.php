<?php

use App\Models\Competition;
use App\Models\CompetitionLevel;
use App\Models\User;

test('organizer can find and restore archived reusable levels from the levels page', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $competition = Competition::create([
        'title' => 'Reusable Level Archive UI',
        'location' => 'Test Center',
        'status' => 'Open for Registration',
        'created_by' => $owner->id,
        'registration_start_date' => now()->subDay(),
        'registration_end_date' => now()->addDay(),
        'exam_start_date' => now()->addDays(2),
        'exam_end_date' => now()->addDays(3),
    ]);
    $level = CompetitionLevel::create([
        'name' => 'Reusable Archive UI Level',
        'memorization_amount' => '5 juz',
        'type' => 'organizer',
        'created_by' => $owner->id,
        'status' => 'active',
    ]);

    $this->actingAs($owner)->post(route('competitions.levels.store-existing', $competition), [
        'competition_id' => $competition->id,
        'competition_level_id' => $level->id,
        'min_age' => 8,
        'max_age' => 14,
        'total_score' => 100,
        'passing_score' => 60,
    ])->assertRedirect();

    $this->delete(route('competition-branches.destroy', $level))
        ->assertRedirect()
        ->assertSessionHas('status', 'تمت أرشفة المستوى لحفظ السجل التاريخي.');
    expect($level->fresh()->status)->toBe('archived');

    $this->get(route('competition-branches.index'))
        ->assertOk()
        ->assertDontSee('Reusable Archive UI Level');
    $this->get(route('competition-branches.index', ['archived' => 1]))
        ->assertOk()
        ->assertSee('Reusable Archive UI Level')
        ->assertSee('استعادة')
        ->assertDontSee('حذف');

    $this->post(route('competition-branches.restore', $level))
        ->assertRedirect()
        ->assertSessionHas('status', 'تمت استعادة المستوى.');
    expect($level->fresh()->status)->toBe('active');

    $this->get(route('competition-branches.index'))
        ->assertOk()
        ->assertSee('Reusable Archive UI Level');
});
