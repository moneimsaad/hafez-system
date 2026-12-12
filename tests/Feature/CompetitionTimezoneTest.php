<?php

use App\Models\Competition;
use App\Models\User;
use App\Services\CompetitionScheduleTimeService;
use App\Services\CompetitionStatusService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

test('organizer wall-clock times save once as UTC and remain stable when a draft is reopened', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $payload = [
        'title' => 'مسابقة بتوقيت القاهرة',
        'registration_start_date' => '2027-01-10T10:00',
        'registration_end_date' => '2027-01-12T18:00',
        'exam_start_date' => '2027-01-13T09:00',
        'exam_end_date' => '2027-01-13T12:00',
        'organizer_timezone' => 'Africa/Cairo',
        'location' => 'القاهرة',
    ];

    $this->actingAs($owner)->post(route('competitions.store'), $payload)->assertRedirect();
    $competition = Competition::query()->firstOrFail();
    expect($competition->organizer_timezone)->toBe('Africa/Cairo')
        ->and($competition->registration_start_date->utc()->format('Y-m-d H:i'))->toBe('2027-01-10 08:00');

    $this->actingAs($owner)->get(route('competitions.edit', $competition))
        ->assertOk()->assertSee('2027-01-10T10:00');
    $this->actingAs($owner)->put(route('competitions.update', $competition), $payload)->assertRedirect();
    expect($competition->fresh()->registration_start_date->utc()->format('Y-m-d H:i'))->toBe('2027-01-10 08:00');
});

test('Cairo, Riyadh and daylight-saving locations convert wall time with their IANA rules', function () {
    $service = app(CompetitionScheduleTimeService::class);
    $dates = ['registration_start_date' => '2027-01-10T10:00', 'registration_end_date' => '2027-01-11T10:00', 'exam_start_date' => '2027-01-12T10:00', 'exam_end_date' => '2027-01-13T10:00'];

    $convert = fn (string $timezone, string $start) => $service->convertInputDates(array_merge($dates, ['registration_start_date' => $start, 'organizer_timezone' => $timezone]))['registration_start_date']->format('Y-m-d H:i');

    expect($convert('Africa/Cairo', '2027-01-10T10:00'))->toBe('2027-01-10 08:00')
        ->and($convert('Asia/Riyadh', '2027-01-10T10:00'))->toBe('2027-01-10 07:00')
        ->and($convert('Europe/Berlin', '2027-01-10T10:00'))->toBe('2027-01-10 09:00')
        ->and($convert('Europe/Berlin', '2027-07-10T10:00'))->toBe('2027-07-10 08:00');
});

test('daylight-saving gaps and repeated local times require an unambiguous replacement', function () {
    $service = app(CompetitionScheduleTimeService::class);
    $dates = ['registration_start_date' => '2027-03-28T02:30', 'registration_end_date' => '2027-03-29T10:00', 'exam_start_date' => '2027-03-30T10:00', 'exam_end_date' => '2027-03-31T10:00', 'organizer_timezone' => 'Europe/Berlin'];

    expect(fn () => $service->convertInputDates($dates))->toThrow(ValidationException::class);
    $dates['registration_start_date'] = '2027-10-31T02:30';
    expect(fn () => $service->convertInputDates($dates))->toThrow(ValidationException::class);
});

test('server opens and closes registration at the same UTC instant regardless of organizer zone', function () {
    $competition = new Competition([
        'status' => 'Registration Open', 'organizer_timezone' => 'Asia/Riyadh',
        'registration_start_date' => '2027-01-10 08:00:00', 'registration_end_date' => '2027-01-10 09:00:00',
        'exam_start_date' => '2027-01-11 09:00:00', 'exam_end_date' => '2027-01-11 10:00:00',
    ]);
    $competition->setAttribute('competition_branches_count', 1);
    $service = app(CompetitionStatusService::class);

    Carbon::setTestNow('2027-01-10 07:59:59');
    expect($service->isRegistrationOpen($competition))->toBeFalse();
    Carbon::setTestNow('2027-01-10 08:00:00');
    expect($service->isRegistrationOpen($competition))->toBeTrue();
    Carbon::setTestNow('2027-01-10 09:00:00');
    expect($service->isRegistrationOpen($competition))->toBeTrue();
    Carbon::setTestNow('2027-01-10 09:00:01');
    expect($service->isRegistrationOpen($competition))->toBeFalse();
    Carbon::setTestNow();
});
