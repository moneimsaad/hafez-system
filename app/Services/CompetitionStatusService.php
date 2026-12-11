<?php

namespace App\Services;

use App\Models\Competition;
use Carbon\Carbon;

class CompetitionStatusService
{
    public function __construct(private CompetitionLifecycleService $lifecycle) {}

    public function isReady(Competition $competition): bool
    {
        // Listing queries preload this aggregate with withCount(). Prefer it
        // over a per-model exists() query so status accessors remain cheap in
        // Blade loops. Eager-loaded collections are the next fallback for
        // detail/public contexts; only otherwise issue a single existence
        // query for an isolated model.
        $hasLevels = array_key_exists('competition_branches_count', $competition->getAttributes())
            ? (int) $competition->getAttribute('competition_branches_count') > 0
            : ($competition->relationLoaded('competitionBranches')
                ? $competition->competitionBranches->isNotEmpty()
                : $competition->competitionBranches()->exists());

        return $hasLevels
            && $competition->registration_start_date !== null
            && $competition->registration_end_date !== null
            && $competition->exam_start_date !== null
            && $competition->exam_end_date !== null;
    }

    public function displayStatus(Competition $competition): string
    {
        $internalStatus = strtolower((string) $competition->status);
        if ($this->lifecycle->isLegacyStatus($competition)) {
            if (in_array($internalStatus, ['closed', 'suspended', 'archived'], true)) {
                return match ($internalStatus) {
                    'closed' => 'مغلق',
                    'suspended' => 'موقوفة',
                    default => 'مؤرشفة',
                };
            }

            if (! $this->isReady($competition)) {
                return 'غير جاهزة';
            }

            // Legacy statuses retain their historical timeline display.
            return $this->timelineStatus($competition);
        }

        return $this->lifecycle->label($this->lifecycle->state($competition));
    }

    private function timelineStatus(Competition $competition): string
    {
        $now = Carbon::now();
        if ($now->lt($competition->registration_start_date)) {
            return 'قريباً';
        }
        if ($now->between($competition->registration_start_date, $competition->registration_end_date)) {
            return 'مفتوح للتسجيل';
        }
        if ($now->lt($competition->exam_start_date)) {
            return 'انتهى التسجيل';
        }
        if ($now->between($competition->exam_start_date, $competition->exam_end_date)) {
            return 'جاري الاختبارات';
        }

        return 'منتهية';
    }

    public function isRegistrationOpen(Competition $competition): bool
    {
        if (! $this->isReady($competition) || ! $this->lifecycle->allowsRegistration($competition)) {
            return false;
        }

        $now = Carbon::now();

        if ($now->gt($competition->registration_end_date)) {
            return false;
        }

        return $this->hasManualRegistrationOverride($competition)
            || $now->gte($competition->registration_start_date);
    }

    /** @return array{label: string, message: string, tone: string, is_open: bool} */
    public function registrationAvailability(Competition $competition): array
    {
        if (! $this->isReady($competition)) {
            return ['label' => 'غير جاهزة', 'message' => 'لم تكتمل إعدادات المسابقة ومواعيدها بعد.', 'tone' => 'secondary', 'is_open' => false];
        }

        $legacyStatus = strtolower(trim((string) $competition->status));
        $state = $this->lifecycle->state($competition);
        $notAllowed = null;

        if ($this->lifecycle->isLegacyStatus($competition)) {
            $notAllowed = match ($legacyStatus) {
                'closed' => ['التسجيل مغلق إدارياً', 'أغلق المنظم التسجيل لهذه المسابقة.'],
                'suspended' => ['المسابقة موقوفة', 'أوقف المنظم هذه المسابقة مؤقتاً.'],
                'archived' => ['المسابقة مؤرشفة', 'هذه المسابقة مؤرشفة ولا تستقبل طلبات جديدة.'],
                'finished' => ['المسابقة مكتملة', 'اكتملت المسابقة ولا تستقبل طلبات جديدة.'],
                default => null,
            };
        } else {
            $notAllowed = match ($state) {
                CompetitionLifecycleService::DRAFT => ['المسابقة غير منشورة', 'لا يمكن التسجيل قبل نشر المسابقة.'],
                CompetitionLifecycleService::PUBLISHED => ['لم يُفتح التسجيل بعد', 'لم يفتح المنظم التسجيل لهذه المسابقة بعد.'],
                CompetitionLifecycleService::REGISTRATION_CLOSED => ['التسجيل مغلق إدارياً', 'أغلق المنظم التسجيل لهذه المسابقة.'],
                CompetitionLifecycleService::EVALUATION => ['المسابقة في مرحلة التقييم', 'انتهى استقبال التسجيلات وبدأ تقييم المشاركين.'],
                CompetitionLifecycleService::RESULTS_PUBLISHED => ['النتائج منشورة', 'انتهى التسجيل وأُعلنت النتائج.'],
                CompetitionLifecycleService::COMPLETED => ['المسابقة مكتملة', 'اكتملت المسابقة ولا تستقبل طلبات جديدة.'],
                default => null,
            };
        }

        if ($notAllowed !== null) {
            return ['label' => $notAllowed[0], 'message' => $notAllowed[1], 'tone' => in_array($state, [CompetitionLifecycleService::EVALUATION, CompetitionLifecycleService::RESULTS_PUBLISHED, CompetitionLifecycleService::COMPLETED], true) ? 'secondary' : 'warning', 'is_open' => false];
        }

        $now = Carbon::now();
        if ($now->gt($competition->registration_end_date)) {
            return ['label' => 'انتهت فترة التسجيل', 'message' => 'انتهت فترة التسجيل في هذه المسابقة.', 'tone' => 'secondary', 'is_open' => false];
        }

        if ($now->lt($competition->registration_start_date) && ! $this->hasManualRegistrationOverride($competition)) {
            return [
                'label' => 'يفتح التسجيل قريباً',
                'message' => 'يفتح التسجيل يوم '.$competition->registration_start_date->format('Y-m-d').' الساعة '.$competition->registration_start_date->format('H:i').'.',
                'tone' => 'warning',
                'is_open' => false,
            ];
        }

        return ['label' => 'مفتوح للتسجيل', 'message' => 'التسجيل متاح الآن حتى '.$competition->registration_end_date->format('Y-m-d').' الساعة '.$competition->registration_end_date->format('H:i').'.', 'tone' => 'success', 'is_open' => true];
    }

    private function hasManualRegistrationOverride(Competition $competition): bool
    {
        return $competition->registration_manually_opened_at !== null
            && $this->lifecycle->state($competition) === CompetitionLifecycleService::REGISTRATION_OPEN;
    }
}
