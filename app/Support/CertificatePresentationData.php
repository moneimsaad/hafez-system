<?php

namespace App\Support;

use App\Models\Certificate;
use App\Models\Result;
use Carbon\CarbonInterface;

final readonly class CertificatePresentationData
{
    private function __construct(
        public string $certificateNumber,
        public string $certificateTitle,
        public string $studentName,
        public array $studentLines,
        public string $competitionTitle,
        public string $organizationName,
        public string $levelLabel,
        public ?string $finalScore,
        public ?string $percentage,
        public ?string $achievementPercentage,
        public bool $dense,
        public bool $ultraDense,
        public string $qrDataUri,
        public bool $showQr,
        public CarbonInterface $issuedAt,
    ) {}

    public static function fromCertificate(Certificate $certificate, string $qrDataUri, string $organizationName, ?bool $showQr = null): self
    {
        $certificate->loadMissing(['student', 'competition', 'competitionBranch', 'result']);
        $snapshot = $certificate->presentation_snapshot;

        return self::make(
            (string) $certificate->certificate_number,
            (string) ($certificate->certificate_type ?: 'شهادة تقدير'),
            (string) data_get($snapshot, 'student_name', $certificate->student?->full_name ?? ''),
            (string) data_get($snapshot, 'competition_title', $certificate->competition?->title ?? ''),
            (string) data_get($snapshot, 'organization_name', $organizationName),
            (string) data_get($snapshot, 'level_name', $certificate->competitionBranch?->name ?? ''),
            (string) data_get($snapshot, 'level_scope', $certificate->competitionBranch?->memorization_amount ?: $certificate->competitionBranch?->description ?? ''),
            data_get($snapshot, 'final_score', $certificate->result?->final_score),
            data_get($snapshot, 'percentage', $certificate->result?->percentage),
            $qrDataUri,
            $showQr ?? $certificate->show_qr ?? true,
            $certificate->issued_at ?? now(),
        );
    }

    public static function fromResult(
        Result $result,
        string $certificateNumber,
        string $qrDataUri,
        bool $showQr,
        string $organizationName,
        CarbonInterface $issuedAt,
    ): self {
        $result->loadMissing(['student', 'competition', 'competitionBranch']);

        return self::make(
            $certificateNumber,
            'شهادة تقدير',
            (string) ($result->student?->full_name ?? ''),
            (string) ($result->competition?->title ?? ''),
            $organizationName,
            (string) ($result->competitionBranch?->name ?? ''),
            (string) ($result->competitionBranch?->memorization_amount ?: $result->competitionBranch?->description ?? ''),
            $result->final_score,
            $result->percentage,
            $qrDataUri,
            $showQr,
            $issuedAt,
        );
    }

    private static function make(
        string $certificateNumber,
        string $certificateTitle,
        string $studentName,
        string $competitionTitle,
        string $organizationName,
        string $branchName,
        string $branchScope,
        mixed $finalScore,
        mixed $percentage,
        string $qrDataUri,
        bool $showQr,
        CarbonInterface $issuedAt,
    ): self {
        $percentage = is_numeric($percentage) ? (float) $percentage : null;
        $percentageText = $percentage === null
            ? null
            : rtrim(rtrim(number_format($percentage, 2, '.', ''), '0'), '.');
        $achievementPercentage = $percentage !== null && $percentage > 75
            ? $percentageText
            : null;
        // Layout density is handled by measuring the rendered sheet in the browser.
        // Character totals do not predict wrapping, so they must not shrink every field.
        $dense = false;
        $ultraDense = false;
        $studentLines = self::wrapWords($studentName, 38);
        $certificateTitle = $certificateTitle === 'شهادة مشاركة' ? 'شهادة مشاركة' : 'شهادة تقدير';

        return new self(
            $certificateNumber,
            $certificateTitle,
            $studentName,
            $studentLines,
            $competitionTitle,
            $organizationName,
            CertificateLevelLabel::format(trim($branchName), trim($branchScope)),
            is_numeric($finalScore) ? (string) $finalScore : null,
            $percentageText,
            $achievementPercentage,
            $dense,
            $ultraDense,
            $qrDataUri,
            $showQr,
            $issuedAt,
        );
    }

    /** @return list<string> */
    private static function wrapWords(string $text, int $maxCharacters): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $lines = [];
        $line = '';

        foreach ($words as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;
            if ($line !== '' && mb_strlen($candidate) > $maxCharacters) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines === [] ? [''] : $lines;
    }
}
