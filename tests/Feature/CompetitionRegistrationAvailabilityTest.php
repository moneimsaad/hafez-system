<?php

use App\Models\Competition;
use App\Services\CompetitionLifecycleService;
use App\Services\CompetitionStatusService;
use Carbon\Carbon;

function registrationAvailabilityFixture(string $status, string $start, string $end): Competition
{
    $competition = new Competition([
        'status' => $status,
        'registration_start_date' => $start,
        'registration_end_date' => $end,
        'exam_start_date' => Carbon::parse($end)->addDay(),
        'exam_end_date' => Carbon::parse($end)->addDays(2),
    ]);
    $competition->setAttribute('competition_branches_count', 1);

    return $competition;
}

test('registration availability distinguishes scheduled, active, and ended periods at inclusive boundaries', function () {
    $service = app(CompetitionStatusService::class);
    $competition = registrationAvailabilityFixture('Registration Open', '2026-12-06 10:00:00', '2026-12-06 12:00:00');

    Carbon::setTestNow('2026-12-06 09:59:59');
    expect($service->registrationAvailability($competition)['label'])->toBe('يفتح التسجيل قريباً')
        ->and($service->registrationAvailability($competition)['message'])->toContain('2026-12-06 الساعة 10:00')
        ->and($service->isRegistrationOpen($competition))->toBeFalse();

    Carbon::setTestNow('2026-12-06 10:00:00');
    expect($service->registrationAvailability($competition)['label'])->toBe('مفتوح للتسجيل')
        ->and($service->isRegistrationOpen($competition))->toBeTrue();

    Carbon::setTestNow('2026-12-06 12:00:00');
    expect($service->registrationAvailability($competition)['is_open'])->toBeTrue();

    Carbon::setTestNow('2026-12-06 12:00:01');
    expect($service->registrationAvailability($competition)['label'])->toBe('انتهت فترة التسجيل')
        ->and($service->isRegistrationOpen($competition))->toBeFalse();

    Carbon::setTestNow();
});

test('registration availability distinguishes administrative closure from other lifecycle states', function () {
    $service = app(CompetitionStatusService::class);
    $start = '2026-12-05 10:00:00';
    $end = '2026-12-07 10:00:00';
    Carbon::setTestNow('2026-12-06 10:00:00');

    expect($service->registrationAvailability(registrationAvailabilityFixture('Registration Closed', $start, $end))['label'])->toBe('التسجيل مغلق إدارياً')
        ->and($service->registrationAvailability(registrationAvailabilityFixture('Published', $start, $end))['label'])->toBe('لم يُفتح التسجيل بعد')
        ->and($service->registrationAvailability(registrationAvailabilityFixture('Evaluation', $start, $end))['label'])->toBe('المسابقة في مرحلة التقييم')
        ->and($service->registrationAvailability(registrationAvailabilityFixture('Results Published', $start, $end))['label'])->toBe('النتائج منشورة')
        ->and($service->registrationAvailability(registrationAvailabilityFixture('Completed', $start, $end))['label'])->toBe('المسابقة مكتملة');

    Carbon::setTestNow();
});

test('registration availability reports missing setup without opening the registration window', function () {
    $competition = registrationAvailabilityFixture(CompetitionLifecycleService::REGISTRATION_OPEN, '2026-12-05 10:00:00', '2026-12-07 10:00:00');
    $competition->setAttribute('competition_branches_count', 0);
    $availability = app(CompetitionStatusService::class)->registrationAvailability($competition);

    expect($availability['label'])->toBe('غير جاهزة')
        ->and($availability['is_open'])->toBeFalse();
});
