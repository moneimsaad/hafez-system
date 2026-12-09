<?php

use App\Models\Certificate;
use App\Models\Competition;
use App\Models\CompetitionBranch;
use App\Models\Registration;
use App\Models\Result;
use App\Models\Student;
use App\Models\User;
use App\Support\CertificatePresentationData;
use Illuminate\Support\Facades\Storage;

test('guest can open the public certificate verification form', function () {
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

    $this->get('/certificates/verify')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'index, follow')
        ->assertSee('<meta name="robots" content="index,follow">', false)
        ->assertSee('التحقق من الشهادة')
        ->assertSee('أدخل رقم الشهادة')
        ->assertDontSee('لم يتم العثور على الشهادة')
        ->assertDontSee('غير نشط');
});

test('invalid certificate lookup renders the intended public not-found state', function () {
    $this->get('/certificates/verify?certificate_number=missing-number')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, follow')
        ->assertSee('<meta name="robots" content="noindex,follow">', false)
        ->assertSee('لم يتم العثور على الشهادة')
        ->assertDontSee('غير نشط')
        ->assertSee('value="missing-number"', false);
});

test('certificate verification named routes generate correctly', function () {
    expect(route('certificates.verify.form'))->toEndWith('/certificates/verify');
    expect(route('certificates.verify', '2026-12345'))->toEndWith('/certificates/verify/2026-12345');
    expect(route('certificates.verify.preview', '2026-12345'))->toEndWith('/certificates/verify/2026-12345/view');
});

test('guests can verify a certificate score and open its safe public preview', function () {
    $owner = User::factory()->create([
        'role' => 'User',
        'name' => 'منظم الشهادة',
        'organization_name' => 'جمعية القرآن للاختبارات',
        'email' => 'private-owner@example.test',
    ]);
    $competition = Competition::create(['title' => 'مسابقة الاختبار العام', 'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(), 'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3), 'location' => 'Center', 'status' => 'Open for Registration', 'created_by' => $owner->id, 'competition_number' => 31]);
    $branch = CompetitionBranch::create(['competition_id' => $competition->id, 'name' => 'حفظ خمسة أجزاء', 'memorization_amount' => '5 أجزاء', 'min_age' => 8, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50]);
    $student = Student::create(['full_name' => 'طالب التحقق العام', 'birth_date' => '2012-01-01', 'gender' => 'Male', 'phone' => '01000000221', 'parent_phone' => '01000000222', 'address' => 'عنوان خاص لا يعرض', 'city' => 'مدينة خاصة', 'center_name' => 'مركز خاص']);
    $registration = Registration::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'status' => 'approved', 'registered_at' => now()]);
    $result = Result::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'registration_id' => $registration->id, 'final_score' => 93.5, 'percentage' => 93.5, 'rank' => 1, 'result_status' => 'successful', 'is_winner' => true]);
    $certificate = Certificate::create(['student_id' => $student->id, 'competition_id' => $competition->id, 'branch_id' => $branch->id, 'result_id' => $result->id, 'certificate_type' => 'شهادة تقدير', 'certificate_number' => 'PUBLIC-SAFE-93', 'qr_code' => 'qr', 'file_path' => 'certificates/public-safe.pdf', 'issued_at' => now()]);

    $this->get(route('certificates.verify', $certificate->certificate_number))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, follow')
        ->assertSee('<meta name="robots" content="noindex,follow">', false)
        ->assertSee('93.50')
        ->assertSee('درجة')
        ->assertSee('الأداء المحقق')
        ->assertSee('93.5%')
        ->assertSee($student->full_name)
        ->assertDontSee('لاختبار تنسيق الشهادة')
        ->assertSee(route('certificates.verify.preview', $certificate->certificate_number), false);

    $this->get(route('certificates.verify.preview', $certificate->certificate_number))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<meta name="robots" content="noindex,nofollow">', false)
        ->assertSee('شهادة تقدير')
        ->assertSee('جمعية القرآن للاختبارات')
        ->assertSee($student->full_name)
        ->assertSee($competition->title)
        ->assertSee($branch->name)
        ->assertSee($certificate->certificate_number)
        ->assertSee('data:image', false)
        ->assertDontSee($student->phone)
        ->assertDontSee($student->parent_phone)
        ->assertDontSee($student->address)
        ->assertDontSee($owner->email)
        ->assertDontSee('لوحة التحكم');

    $this->get(route('certificates.verify.preview', 'MISSING-CERTIFICATE'))
        ->assertNotFound();

    $this->get(route('certificates.show', $certificate))
        ->assertRedirect(route('login'));
});

test('authenticated certificate show route presents the issuing organization and recognition details', function () {
    $owner = User::factory()->create(['role' => 'User', 'organization_name' => 'مسجد الفتح']);
    $competition = Competition::create(['title' => 'Certificate Competition', 'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(), 'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3), 'location' => 'Center', 'status' => 'Open for Registration', 'created_by' => $owner->id, 'competition_number' => 1]);
    $branch = CompetitionBranch::create(['competition_id' => $competition->id, 'name' => 'Level', 'memorization_amount' => '5 juz', 'min_age' => 5, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50]);
    $student = Student::create(['full_name' => 'Student', 'birth_date' => '2012-01-01', 'gender' => 'Male', 'phone' => '01000000000', 'parent_phone' => '01000000001', 'address' => 'Address', 'city' => 'City', 'center_name' => 'Center']);
    $registration = Registration::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'status' => 'approved', 'registered_at' => now()]);
    $result = Result::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'registration_id' => $registration->id, 'final_score' => 90, 'percentage' => 90, 'rank' => 1, 'result_status' => 'successful', 'is_winner' => true]);
    $certificate = Certificate::create(['student_id' => $student->id, 'competition_id' => $competition->id, 'branch_id' => $branch->id, 'result_id' => $result->id, 'certificate_type' => 'Winner', 'certificate_number' => '2026-54321', 'qr_code' => 'qr', 'file_path' => 'certificates/test.pdf', 'issued_at' => now()]);

    $this->actingAs($owner)->get(route('certificates.show', $certificate))
        ->assertOk()
        ->assertSee('مسجد الفتح')
        ->assertSee('Hafez System')
        ->assertSee('certificate-sheet__brand-logo', false)
        ->assertSee('certificate-sheet--screen', false)
        ->assertSee('data-certificate-export', false)
        ->assertDontSee(route('certificates.original', $certificate), false)
        ->assertSee('وقد تحققت نسبة <strong dir="ltr">90%</strong>', false)
        ->assertSee($certificate->certificate_number)
        ->assertSee('data:image', false)
        ->assertSee('طباعة')
        ->assertDontSee('فتح الملف')
        ->assertDontSee('تشهد منصة Hafez System بأن الطالب/ـة')
        ->assertDontSee('certificate-sheet__mark', false);
    $this->get(route('certificates.verify', $certificate->certificate_number))
        ->assertOk()
        ->assertSee('شهادة صحيحة')
        ->assertSee($certificate->certificate_number)
        ->assertSee('الأداء المحقق')
        ->assertSee('90%')
        ->assertDontSee('90.00%');
});

test('stored QR visibility stays consistent in organizer and public certificate views', function () {
    $owner = User::factory()->create(['role' => 'User', 'organization_name' => 'جهة اختبار QR']);
    $competition = Competition::create([
        'title' => 'مسابقة اختبار حفظ القرآن',
        'registration_start_date' => now()->subDay(),
        'registration_end_date' => now()->addDay(),
        'exam_start_date' => now()->addDays(2),
        'exam_end_date' => now()->addDays(3),
        'location' => 'مركز اختبار',
        'status' => 'Results Published',
        'created_by' => $owner->id,
        'competition_number' => 1,
    ]);
    $branch = CompetitionBranch::create([
        'competition_id' => $competition->id,
        'name' => 'المستوى الأول',
        'memorization_amount' => 'جزء عم',
        'min_age' => 5,
        'max_age' => 18,
        'total_score' => 100,
        'passing_score' => 50,
    ]);
    $student = Student::create([
        'full_name' => 'طالب اختبار QR',
        'birth_date' => '2012-01-01',
        'gender' => 'Male',
        'phone' => '01000000331',
        'parent_phone' => '01000000332',
        'address' => 'عنوان اختبار',
        'city' => 'مدينة اختبار',
        'center_name' => 'مركز اختبار',
    ]);
    $registration = Registration::create([
        'competition_id' => $competition->id,
        'branch_id' => $branch->id,
        'student_id' => $student->id,
        'status' => 'approved',
        'registered_at' => now(),
    ]);
    $result = Result::create([
        'competition_id' => $competition->id,
        'branch_id' => $branch->id,
        'student_id' => $student->id,
        'registration_id' => $registration->id,
        'final_score' => 82,
        'percentage' => 82,
        'rank' => 1,
        'result_status' => 'successful',
        'is_winner' => true,
    ]);
    $certificate = Certificate::create([
        'student_id' => $student->id,
        'competition_id' => $competition->id,
        'branch_id' => $branch->id,
        'result_id' => $result->id,
        'certificate_type' => 'شهادة تقدير',
        'certificate_number' => 'CERT-QR-HIDDEN',
        'qr_code' => 'https://hafez.example.test/certificates/verify/CERT-QR-HIDDEN',
        'show_qr' => false,
        'file_path' => 'certificates/CERT-QR-HIDDEN.pdf',
        'issued_at' => now(),
    ]);

    $this->actingAs($owner)
        ->get(route('certificates.show', $certificate))
        ->assertOk()
        ->assertSee('CERT-QR-HIDDEN')
        ->assertDontSee('alt="QR Code"', false);

    auth()->logout();

    $this->get(route('certificates.verify.preview', $certificate->certificate_number))
        ->assertOk()
        ->assertSee('CERT-QR-HIDDEN')
        ->assertDontSee('alt="QR Code"', false);
});

test('certificate downloads require ownership and handle a missing file', function () {
    Storage::fake('public');
    Storage::fake('local');
    $owner = User::factory()->create(['role' => 'User']);
    $other = User::factory()->create(['role' => 'User']);
    $competition = Competition::create(['title' => 'Download test', 'location' => 'Test', 'status' => 'active', 'created_by' => $owner->id, 'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(), 'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3)]);
    $branch = CompetitionBranch::create(['competition_id' => $competition->id, 'name' => 'Test', 'memorization_amount' => '1', 'min_age' => 5, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50]);
    $student = Student::create(['full_name' => 'Test Student', 'birth_date' => '2012-01-01', 'gender' => 'Male', 'phone' => '01000000000', 'parent_phone' => '01100000000', 'address' => 'Test', 'city' => 'Test', 'center_name' => 'Test']);
    $registration = Registration::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'status' => 'approved', 'registered_at' => now()]);
    $result = Result::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'registration_id' => $registration->id, 'final_score' => 90, 'percentage' => 90, 'rank' => 1, 'result_status' => 'successful']);
    $certificate = Certificate::create(['student_id' => $student->id, 'competition_id' => $competition->id, 'branch_id' => $branch->id, 'result_id' => $result->id, 'certificate_type' => 'شهادة تقدير', 'certificate_number' => 'CERT-TEST', 'qr_code' => 'qr', 'file_path' => 'certificates/CERT-TEST.pdf', 'issued_at' => now()]);
    $url = route('certificates.download', $certificate);
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($other)->get($url)->assertForbidden();
    $this->actingAs($owner)->get($url)->assertRedirect(route('certificates.show', $certificate))->assertSessionHas('error');
    Storage::disk('local')->put($certificate->file_path, '%PDF-test');
    $this->get($url)->assertOk()->assertDownload('CERT-TEST.pdf')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $originalUrl = route('certificates.original', $certificate);
    $this->get($originalUrl)->assertOk()->assertDownload('CERT-TEST.pdf');
    $this->actingAs($other)->get($originalUrl)->assertForbidden();
    Storage::disk('local')->delete($certificate->file_path);
    Storage::disk('public')->put($certificate->file_path, '%PDF-legacy-test');
    $this->actingAs($owner);
    $this->get($url)->assertOk()->assertDownload('CERT-TEST.pdf');
});

test('new certificate export is available to its organizer and public verification preview', function () {
    $owner = User::factory()->create(['role' => 'User']);
    $competition = Competition::create(['title' => 'Client export test', 'location' => 'Test', 'status' => 'active', 'created_by' => $owner->id, 'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(), 'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3)]);
    $branch = CompetitionBranch::create(['competition_id' => $competition->id, 'name' => 'Test', 'memorization_amount' => '1', 'min_age' => 5, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50]);
    $student = Student::create(['full_name' => 'Client Export Student', 'birth_date' => '2012-01-01', 'gender' => 'Male', 'phone' => '01000000000', 'parent_phone' => '01100000000', 'address' => 'Test', 'city' => 'Test', 'center_name' => 'Test']);
    $registration = Registration::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'status' => 'approved', 'registered_at' => now()]);
    $result = Result::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'registration_id' => $registration->id, 'final_score' => 90, 'percentage' => 90, 'rank' => 1, 'result_status' => 'successful']);
    $certificate = Certificate::create(['student_id' => $student->id, 'competition_id' => $competition->id, 'branch_id' => $branch->id, 'result_id' => $result->id, 'certificate_type' => 'شهادة تقدير', 'certificate_number' => 'CERT-CLIENT-EXPORT-2026', 'qr_code' => route('certificates.verify', 'CERT-CLIENT-EXPORT-2026'), 'file_path' => '', 'issued_at' => now()]);

    $this->actingAs($owner)
        ->get(route('certificates.show', $certificate))
        ->assertOk()
        ->assertSee('data-certificate-export', false)
        ->assertSee('data-certificate-number="CERT-CLIENT-EXPORT-2026"', false)
        ->assertDontSee(route('certificates.download', $certificate), false);

    auth()->logout();
    $this->get(route('certificates.verify.preview', $certificate->certificate_number))
        ->assertOk()
        ->assertSee('data-certificate-export', false)
        ->assertSee('CERT-CLIENT-EXPORT-2026')
        ->assertDontSee('لوحة التحكم');
});

test('legacy certificate offers a marked display export and keeps its protected original PDF', function () {
    Storage::fake('local');
    $owner = User::factory()->create(['role' => 'User']);
    $competition = Competition::create(['title' => 'Legacy source title', 'location' => 'Test', 'status' => 'active', 'created_by' => $owner->id, 'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(), 'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3)]);
    $branch = CompetitionBranch::create(['competition_id' => $competition->id, 'name' => 'Legacy level', 'memorization_amount' => '1', 'min_age' => 5, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50]);
    $student = Student::create(['full_name' => 'Legacy student at issue', 'birth_date' => '2012-01-01', 'gender' => 'Male', 'phone' => '01000000000', 'parent_phone' => '01100000000', 'address' => 'Test', 'city' => 'Test', 'center_name' => 'Test']);
    $registration = Registration::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'status' => 'approved', 'registered_at' => now()]);
    $result = Result::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'registration_id' => $registration->id, 'final_score' => 90, 'percentage' => 90, 'rank' => 1, 'result_status' => 'successful']);
    $certificate = Certificate::create(['student_id' => $student->id, 'competition_id' => $competition->id, 'branch_id' => $branch->id, 'result_id' => $result->id, 'certificate_type' => 'شهادة مشاركة', 'certificate_number' => 'CERT-HISTORIC-ORIGINAL', 'qr_code' => route('certificates.verify', 'CERT-HISTORIC-ORIGINAL'), 'file_path' => 'certificates/CERT-HISTORIC-ORIGINAL.pdf', 'issued_at' => now()]);
    $originalPdf = '%PDF-1.7 historical official contents';
    Storage::disk('local')->put($certificate->file_path, $originalPdf);

    $this->actingAs($owner)
        ->get(route('certificates.show', $certificate))
        ->assertOk()
        ->assertSee('data-certificate-export', false)
        ->assertSee('data-certificate-display-copy="true"', false)
        ->assertSee('تحميل PDF')
        ->assertDontSee('تحميل PDF — نسخة العرض')
        ->assertSee('نسخة العرض مبنية على البيانات المتاحة حاليًا، وقد تختلف عن الأصل التاريخي.')
        ->assertDontSee(route('certificates.original', $certificate), false)
        ->assertDontSee('تنزيل ملف PDF التاريخي الأصلي');
    $this->actingAs($owner)
        ->get(route('certificates.download', $certificate))
        ->assertOk()
        ->assertDownload('CERT-HISTORIC-ORIGINAL.pdf');
    Storage::disk('local')->assertExists($certificate->file_path);
    expect(Storage::disk('local')->get($certificate->file_path))->toBe($originalPdf)
        ->and($certificate->fresh()->presentation_snapshot)->toBeNull()
        ->and($certificate->fresh()->certificate_number)->toBe('CERT-HISTORIC-ORIGINAL');

    $competition->update(['title' => 'Changed relation after issue']);
    auth()->logout();
    $this->get(route('certificates.verify.preview', $certificate->certificate_number))
        ->assertOk()
        ->assertSee('Changed relation after issue')
        ->assertSee('data-certificate-export', false)
        ->assertSee('data-certificate-display-copy="true"', false)
        ->assertSee('نسخة عرض من البيانات المتاحة حاليًا، وقد تختلف عن الأصل التاريخي.')
        ->assertDontSee(route('certificates.original', $certificate), false)
        ->assertDontSee('تنزيل ملف PDF التاريخي الأصلي');
});

test('certificate achievement recognition is only rendered above seventy five percent', function () {
    $owner = User::factory()->create(['role' => 'User', 'organization_name' => 'جمعية النور']);
    $competition = Competition::create(['title' => 'مسابقة النور', 'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(), 'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3), 'location' => 'Center', 'status' => 'Open for Registration', 'created_by' => $owner->id, 'competition_number' => 2]);
    $branch = CompetitionBranch::create(['competition_id' => $competition->id, 'name' => 'المستوى الخامس', 'memorization_amount' => 'حفظ القرآن الكريم كاملاً', 'min_age' => 5, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50]);

    foreach ([75, 74] as $percentage) {
        $student = Student::create(['full_name' => "Student {$percentage}", 'birth_date' => '2012-01-01', 'gender' => 'Male', 'phone' => "010000000{$percentage}", 'parent_phone' => "011000000{$percentage}", 'address' => 'Address', 'city' => 'City', 'center_name' => 'Center']);
        $registration = Registration::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'status' => 'approved', 'registered_at' => now()]);
        $result = Result::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'registration_id' => $registration->id, 'final_score' => $percentage, 'percentage' => $percentage, 'rank' => 1, 'result_status' => 'successful']);
        $certificate = Certificate::create(['student_id' => $student->id, 'competition_id' => $competition->id, 'branch_id' => $branch->id, 'result_id' => $result->id, 'certificate_type' => 'شهادة تقدير', 'certificate_number' => "CERT-{$percentage}", 'qr_code' => 'qr', 'file_path' => "certificates/{$percentage}.pdf", 'issued_at' => now()]);

        $this->actingAs($owner)->get(route('certificates.show', $certificate))
            ->assertOk()
            ->assertDontSee('وقد تحققت نسبة');
    }
});

test('the shared certificate template renders the same official presentation content', function () {
    $certificate = new Certificate([
        'certificate_number' => 'CERT-PDF-1',
        'certificate_type' => 'شهادة تقدير',
        'issued_at' => now(),
    ]);
    $certificate->setRelation('student', new Student(['full_name' => 'اسم طالب طويل لاختبار سلامة عرض الشهادة']));
    $certificate->setRelation('competition', new Competition(['title' => 'مسابقة الأوقاف لحفظ القرآن الكريم']));
    $certificate->setRelation('competitionBranch', new CompetitionBranch(['name' => 'المستوى الخامس', 'memorization_amount' => 'حفظ القرآن الكريم كاملاً']));
    $certificate->setRelation('result', new Result(['percentage' => 88]));
    $presentation = CertificatePresentationData::fromCertificate($certificate, 'data:image/png;base64,test', 'مسجد الفتح');

    $html = view('certificate.partials.certificate-sheet', ['presentation' => $presentation])->render();

    expect($html)->toContain('مسجد الفتح')
        ->and($html)->toContain('88%')
        ->and($html)->toContain('certificate-sheet__brand-logo')
        ->and($html)->toContain('data:image/png;base64,test')
        ->and($html)->toContain('certificate-sheet--screen')
        ->and($html)->toContain('certificate-sheet__body')
        ->and($html)->toContain('CERT-PDF-1')
        ->and($html)->not->toContain('Hafez System</strong>')
        ->and($html)->not->toContain('certificate-sheet--pdf');
});

test('shared certificate presentation preserves existing percentage and level-label rules', function () {
    $certificate = new Certificate(['certificate_number' => 'CERT-RULES', 'certificate_type' => 'شهادة مشاركة', 'issued_at' => now()]);
    $certificate->setRelation('student', new Student(['full_name' => 'اسم تجريبي']));
    $certificate->setRelation('competition', new Competition(['title' => 'مسابقة تجريبية']));
    $certificate->setRelation('competitionBranch', new CompetitionBranch(['name' => 'جزء عم', 'memorization_amount' => 'جزء عم']));
    $certificate->setRelation('result', new Result(['percentage' => 75]));
    $atThreshold = CertificatePresentationData::fromCertificate($certificate, 'data:image/png;base64,test', 'جهة تجريبية');

    expect($atThreshold->certificateTitle)->toBe('شهادة مشاركة')
        ->and($atThreshold->levelLabel)->toBe('جزء عم')
        ->and($atThreshold->achievementPercentage)->toBeNull();

    $certificate->setRelation('result', new Result(['percentage' => 75.01]));
    $aboveThreshold = CertificatePresentationData::fromCertificate($certificate, 'data:image/png;base64,test', 'جهة تجريبية');

    expect($aboveThreshold->achievementPercentage)->toBe('75.01');
});

test('long synthetic Arabic certificate stays in the shared browser presentation', function () {
    $certificate = new Certificate([
        'certificate_number' => 'CERT-LONG-ARABIC-20261206',
        'certificate_type' => 'شهادة تقدير',
        'issued_at' => now(),
    ]);
    $certificate->setRelation('student', new Student(['full_name' => str_repeat('عبد الرحمن محمد ', 8)]));
    $certificate->setRelation('competition', new Competition(['title' => str_repeat('مسابقة حفظ القرآن الكريم ', 7)]));
    $certificate->setRelation('competitionBranch', new CompetitionBranch([
        'name' => str_repeat('المستوى المتقدم ', 5),
        'memorization_amount' => str_repeat('حفظ القرآن الكريم كاملاً مع أحكام التجويد ', 4),
    ]));
    $certificate->setRelation('result', new Result(['percentage' => 99.99]));
    $qr = 'data:image/png;base64,synthetic-qr';
    $presentation = CertificatePresentationData::fromCertificate($certificate, $qr, str_repeat('الجمعية المنظمة لمسابقات القرآن الكريم ', 4));
    expect($presentation->studentLines)->toHaveCount(4);
    $html = view('certificate.partials.certificate-sheet', ['presentation' => $presentation])->render();
    expect($presentation->dense)->toBeFalse()
        ->and($presentation->ultraDense)->toBeFalse()
        ->and($html)->toContain('CERT-LONG-ARABIC-20261206')
        ->and($html)->toContain('certificate-sheet__student')
        ->and($html)->toContain($qr)
        ->and($html)->toContain('وقد تحققت نسبة')
        ->and($html)->not->toContain('certificate-sheet--pdf');
});
