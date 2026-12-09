<?php

use App\Models\Certificate;
use App\Models\Competition;
use App\Models\CompetitionBranch;
use App\Models\Registration;
use App\Models\Result;
use App\Models\Student;
use App\Models\User;
use App\Services\LegacyCertificateMigrationService;
use Illuminate\Support\Facades\Storage;

function migrationBackup(string $name, string $contents): string
{
    $directory = storage_path('framework/testing/certificate-backup-'.bin2hex(random_bytes(6)));
    mkdir($directory.'/certificates', 0700, true);
    file_put_contents($directory.'/database.sql', '-- synthetic database backup');
    file_put_contents($directory.'/certificates/'.$name, $contents);

    return $directory;
}

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

test('dry run and verified migration preserve content and safely resume', function () {
    $path = 'certificates/CERT-MIGRATE.pdf';
    Storage::disk('public')->put($path, '%PDF-synthetic');
    $backup = migrationBackup('CERT-MIGRATE.pdf', '%PDF-synthetic');
    $migration = app(LegacyCertificateMigrationService::class);
    expect($migration->migrate($path)['status'])->toBe('would_migrate');
    Storage::disk('public')->assertExists($path);
    Storage::disk('local')->assertMissing($path);
    expect($migration->migrate($path, true, $backup)['status'])->toBe('migrated');
    Storage::disk('public')->assertMissing($path);
    expect(Storage::disk('local')->get($path))->toBe('%PDF-synthetic')
        ->and($migration->migrate($path, true, $backup)['status'])->toBe('private_only');

    // Simulate interruption after publication but before removal of the original.
    Storage::disk('public')->put($path, '%PDF-synthetic');
    expect($migration->migrate($path)['status'])->toBe('matching_copies')
        ->and($migration->migrate($path, true, $backup)['status'])->toBe('migrated');
    Storage::disk('public')->assertMissing($path);
});

test('missing files conflicting destinations and mismatched backups never delete originals', function () {
    $migration = app(LegacyCertificateMigrationService::class);
    $path = 'certificates/CERT-CONFLICT.pdf';
    expect($migration->migrate($path)['status'])->toBe('missing')
        ->and($migration->migrate('../secret.pdf')['status'])->toBe('invalid_path');
    Storage::disk('public')->put($path, 'source');
    Storage::disk('local')->put($path, 'different');
    $backup = migrationBackup('CERT-CONFLICT.pdf', 'source');
    expect($migration->migrate($path, true, $backup)['status'])->toBe('conflict');
    expect(Storage::disk('public')->get($path))->toBe('source')
        ->and(Storage::disk('local')->get($path))->toBe('different');
    $path2 = 'certificates/CERT-BACKUP.pdf';
    Storage::disk('public')->put($path2, 'source');
    expect($migration->migrate($path2, true, $backup)['status'])->toBe('backup_mismatch');
    Storage::disk('public')->assertExists($path2);
    Storage::disk('local')->assertMissing($path2);
});

test('copy failure retains the source and does not publish a private file', function () {
    $path = 'certificates/CERT-FAIL.pdf';
    Storage::disk('public')->put($path, 'source');
    $backup = migrationBackup('CERT-FAIL.pdf', 'source');
    $migration = new class extends LegacyCertificateMigrationService
    {
        protected function copyFile(string $source, string $destination): bool
        {
            return false;
        }
    };
    expect($migration->migrate($path, true, $backup)['status'])->toBe('error');
    Storage::disk('public')->assertExists($path);
    Storage::disk('local')->assertMissing($path);
});

test('migration command requires backup confirmation and leaves database references unchanged', function () {
    $owner = User::factory()->create();
    $competition = Competition::create(['title' => 'Synthetic migration', 'created_by' => $owner->id, 'status' => 'active', 'location' => 'Test', 'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(), 'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3)]);
    $branch = CompetitionBranch::create(['competition_id' => $competition->id, 'name' => 'Test', 'memorization_amount' => '1', 'min_age' => 5, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50]);
    $student = Student::create(['full_name' => 'Synthetic Student', 'birth_date' => '2012-01-01', 'gender' => 'Male', 'phone' => '01000000001', 'parent_phone' => '01100000001', 'address' => 'Test', 'city' => 'Test', 'center_name' => 'Test']);
    $registration = Registration::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'status' => 'approved', 'registered_at' => now()]);
    $result = Result::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'registration_id' => $registration->id, 'final_score' => 80, 'percentage' => 80, 'rank' => 1, 'result_status' => 'successful']);
    $certificate = Certificate::create(['student_id' => $student->id, 'competition_id' => $competition->id, 'branch_id' => $branch->id, 'result_id' => $result->id, 'certificate_type' => 'Test', 'certificate_number' => 'CERT-COMMAND', 'qr_code' => 'qr', 'file_path' => 'certificates/CERT-COMMAND.pdf', 'issued_at' => now()]);
    Storage::disk('public')->put($certificate->file_path, 'test-pdf');
    $backup = migrationBackup('CERT-COMMAND.pdf', 'test-pdf');
    $this->artisan('hafez:migrate-legacy-certificates')->assertSuccessful();
    Storage::disk('public')->assertExists($certificate->file_path);
    $this->artisan('hafez:migrate-legacy-certificates', ['--execute' => true, '--backup-dir' => $backup])->assertFailed();
    $this->artisan('hafez:migrate-legacy-certificates', ['--execute' => true, '--backup-dir' => $backup, '--backup-verified' => true])->assertSuccessful();
    expect($certificate->fresh()->file_path)->toBe('certificates/CERT-COMMAND.pdf');
    Storage::disk('public')->assertMissing($certificate->file_path);
    $this->actingAs($owner)->get(route('certificates.download', $certificate))->assertOk()->assertDownload('CERT-COMMAND.pdf');
    auth()->logout();
    $this->get(route('certificates.download', $certificate))->assertRedirect(route('login'));
    $this->get('/storage/'.$certificate->file_path)->assertForbidden();
});

test('migration command skips browser-generated certificates without stored PDFs', function () {
    $owner = User::factory()->create();
    $competition = Competition::create(['title' => 'Synthetic client PDF', 'created_by' => $owner->id, 'status' => 'active', 'location' => 'Test', 'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(), 'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3)]);
    $branch = CompetitionBranch::create(['competition_id' => $competition->id, 'name' => 'Test', 'memorization_amount' => '1', 'min_age' => 5, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50]);
    $student = Student::create(['full_name' => 'Synthetic Student', 'birth_date' => '2012-01-01', 'gender' => 'Male', 'phone' => '01000000001', 'parent_phone' => '01100000001', 'address' => 'Test', 'city' => 'Test', 'center_name' => 'Test']);
    $registration = Registration::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'status' => 'approved', 'registered_at' => now()]);
    $result = Result::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'registration_id' => $registration->id, 'final_score' => 80, 'percentage' => 80, 'rank' => 1, 'result_status' => 'successful']);
    $certificate = Certificate::create(['student_id' => $student->id, 'competition_id' => $competition->id, 'branch_id' => $branch->id, 'result_id' => $result->id, 'certificate_type' => 'شهادة تقدير', 'certificate_number' => 'CERT-CLIENT-MIGRATION', 'qr_code' => 'qr', 'file_path' => '', 'issued_at' => now()]);

    $this->artisan('hafez:migrate-legacy-certificates')
        ->assertSuccessful()
        ->expectsOutputToContain('no_stored_pdf: 1');

    expect($certificate->fresh()->file_path)->toBe('');
    Storage::disk('local')->assertMissing('certificates/'.$certificate->certificate_number.'.pdf');
});
