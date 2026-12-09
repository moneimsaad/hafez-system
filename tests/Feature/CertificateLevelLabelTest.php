<?php

use App\Models\Certificate;
use App\Models\Competition;
use App\Models\CompetitionBranch;
use App\Models\Student;
use App\Models\User;
use App\Support\CertificateLevelLabel;
use App\Support\CertificatePresentationData;

test('certificate level labels do not repeat an identical scope', function () {
    expect(CertificateLevelLabel::format('جزء عم', 'جزء عم'))->toBe('جزء عم')
        ->and(CertificateLevelLabel::format(' جزء عم ', '  جزء   عم '))->toBe('جزء عم')
        ->and(CertificateLevelLabel::format('المستوى الخامس', 'حفظ القرآن كاملاً'))->toBe('المستوى الخامس — حفظ القرآن كاملاً')
        ->and(CertificateLevelLabel::format('', 'حفظ القرآن كاملاً'))->toBe('حفظ القرآن كاملاً');
});

test('shared certificate preview displays the level once when the scope repeats its name', function () {
    $owner = User::factory()->create(['role' => 'User']);
    $competition = Competition::create(['title' => 'مسابقة اختبار الشهادة', 'location' => 'القاهرة', 'status' => 'Results Published', 'created_by' => $owner->id, 'registration_start_date' => now()->subDays(3), 'registration_end_date' => now()->subDays(2), 'exam_start_date' => now()->subDay(), 'exam_end_date' => now()]);
    $branch = CompetitionBranch::create(['competition_id' => $competition->id, 'name' => 'جزء عم', 'memorization_amount' => 'جزء عم', 'min_age' => 6, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50]);
    $student = Student::create(['full_name' => 'طالب اختبار', 'birth_date' => '2012-01-01', 'gender' => 'Male', 'phone' => '01011111111', 'parent_phone' => '01111111111', 'address' => 'القاهرة', 'city' => 'القاهرة', 'center_name' => 'مركز اختبار']);
    $certificate = new Certificate(['certificate_number' => 'CERT-LEVEL-TEST', 'issued_at' => now()]);
    $certificate->setRelation('competitionBranch', $branch);
    $certificate->setRelation('student', $student);
    $certificate->setRelation('competition', $competition);
    $certificate->setRelation('result', null);

    $presentation = CertificatePresentationData::fromCertificate($certificate, 'data:image/png;base64,test', 'الجهة المنظمة', false);
    $preview = view('certificate.partials.certificate-sheet', ['presentation' => $presentation])->render();

    expect(substr_count($preview, 'جزء عم'))->toBe(1)
        ->and($preview)->toContain('certificate-sheet--screen')
        ->and($preview)->toContain('certificate-sheet__brand-logo')
        ->and($preview)->toContain('CERT-LEVEL-TEST')
        ->and($preview)->not->toContain('alt="QR Code"');
});
