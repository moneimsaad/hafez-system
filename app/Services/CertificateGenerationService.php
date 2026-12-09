<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Result;

class CertificateGenerationService
{
    public function __construct(private readonly PlatformSettingsService $settings) {}

    public function generate(Result $result): Certificate
    {
        app(CompetitionLifecycleService::class)->assertAllowsCertificateGeneration($result->competition()->firstOrFail());
        $result->loadMissing(['student', 'competition.creator', 'competitionBranch']);
        $number = $this->uniqueNumber();
        $issuedAt = now();
        $verificationUrl = url('/certificates/verify/'.$number);
        $showQr = $this->settings->boolean('certificate.show_qr', true);
        $branch = $result->competitionBranch;
        $organizer = $result->competition?->creator;

        return Certificate::create([
            'student_id' => $result->student_id,
            'competition_id' => $result->competition_id,
            'branch_id' => $result->branch_id,
            'result_id' => $result->id,
            'certificate_type' => 'شهادة تقدير',
            'certificate_number' => $number,
            'qr_code' => $verificationUrl,
            'show_qr' => $showQr,
            'presentation_snapshot' => [
                'student_name' => (string) ($result->student?->full_name ?? ''),
                'organization_name' => (string) ($organizer?->organization_name ?: $organizer?->name ?: 'الجهة المنظمة'),
                'competition_title' => (string) ($result->competition?->title ?? ''),
                'level_name' => (string) ($branch?->name ?? ''),
                'level_scope' => (string) ($branch?->memorization_amount ?: $branch?->description ?? ''),
                'final_score' => $result->final_score === null ? null : (string) $result->final_score,
                'percentage' => $result->percentage === null ? null : (string) $result->percentage,
            ],
            'template_version' => 'certificate-v1',
            // The legacy column is non-nullable. An empty path marks this
            // certificate for authorized client-side PDF generation.
            'file_path' => '',
            'issued_at' => $issuedAt,
        ]);
    }

    private function uniqueNumber(): string
    {
        do {
            $prefix = trim((string) $this->settings->get('certificate.number_prefix', 'CERT')) ?: 'CERT';
            $prefix = preg_replace('/[^A-Za-z0-9_-]/', '', $prefix) ?: 'CERT';
            $number = $prefix.'-'.now()->format('YmdHis').'-'.strtoupper(bin2hex(random_bytes(4)));
        } while (Certificate::query()->where('certificate_number', $number)->exists());

        return $number;
    }
}
