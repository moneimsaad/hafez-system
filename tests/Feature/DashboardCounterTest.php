<?php

use App\Models\Competition;
use App\Models\CompetitionBranch;
use App\Models\User;
use Carbon\Carbon;

test('dashboard counts explicit registration-open lifecycle status', function () {
    $now = Carbon::parse('2026-11-27 10:00:00');
    Carbon::setTestNow($now);

    $owner = User::factory()->create();
    $competition = Competition::create([
        'title' => 'Open Dashboard Counter',
        'location' => 'Test Center',
        'status' => 'Registration Open',
        'created_by' => $owner->id,
        'registration_start_date' => $now->copy()->subHour(),
        'registration_end_date' => $now->copy()->addDay(),
        'exam_start_date' => $now->copy()->addDays(2),
        'exam_end_date' => $now->copy()->addDays(3),
    ]);

    CompetitionBranch::create([
        'competition_id' => $competition->id,
        'name' => 'Test Level',
        'memorization_amount' => 'Juz Amma',
        'min_age' => 6,
        'max_age' => 12,
        'total_score' => 100,
        'passing_score' => 60,
    ]);

    try {
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['مسابقات منشورة', '1'])
            ->assertSeeInOrder(['التسجيل متاح الآن', '1']);
    } finally {
        Carbon::setTestNow();
    }
});
