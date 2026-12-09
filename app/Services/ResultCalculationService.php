<?php

namespace App\Services;

use App\Models\CommitteeStudent;
use App\Models\Competition;
use App\Models\Evaluation;
use App\Models\Registration;
use App\Models\Result;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResultCalculationService
{
    public function __construct(private CompetitionScoringRulesService $scoringRules, private CompetitionLifecycleService $lifecycle) {}

    public function generate(Competition $competition, int $branchId): Collection
    {
        return DB::transaction(function () use ($competition, $branchId) {
            $locked = Competition::query()->whereKey($competition->id)->lockForUpdate()->firstOrFail();

            return $this->generateLocked($locked, $branchId);
        });
    }

    private function generateLocked(Competition $competition, int $branchId): Collection
    {
        $this->lifecycle->assertAllowsResultGeneration($competition);
        $branch = $competition->competitionBranches()->whereKey($branchId)->firstOrFail();
        $mode = data_get($competition->rules, 'multiple_judges', 'average');
        $mode = $mode === 'sum' ? 'sum' : 'average';
        $registrations = $this->approvedRegistrations($competition, $branch->id);

        if ($registrations->isEmpty()) {
            throw ValidationException::withMessages([
                'branch_id' => 'لا توجد تسجيلات مقبولة مؤهلة لتوليد النتائج في هذا المستوى.',
            ]);
        }

        $evaluations = $this->submittedEvaluations($competition, $branch->id);
        $this->assertRequiredEvaluationsComplete($registrations, $competition, $branch->id, $evaluations);
        $results = collect();
        $lockedIds = [];

        foreach ($registrations as $registration) {
            $existing = Result::query()->where('registration_id', $registration->id)->first();
            if ($existing !== null) {
                $results->push($existing);
                $lockedIds[] = $existing->id;

                continue;
            }
            $studentEvaluations = $evaluations->get($registration->id, collect());
            $values = $studentEvaluations->pluck('total_score')->map(fn ($value) => (float) $value);
            $finalScore = $mode === 'sum' ? $values->sum() : $values->avg();
            $maximumScore = $this->scoringRules->maximumForBranch($branch);
            if ($mode === 'sum') {
                $maximumScore *= $studentEvaluations->count();
            }
            $percentage = $maximumScore > 0 ? ($finalScore / $maximumScore) * 100 : 0;
            $first = $studentEvaluations->first();
            $results->push(Result::updateOrCreate(
                ['registration_id' => $registration->id],
                [
                    'competition_id' => $competition->id,
                    'branch_id' => $branch->id,
                    'student_id' => $first->student_id,
                    'final_score' => round($finalScore, 2),
                    'percentage' => round($percentage, 2),
                    'result_status' => $finalScore >= (float) $branch->passing_score ? 'successful' : 'failed',
                    'is_winner' => $finalScore >= (float) $branch->passing_score,
                    // Legacy approved_at now records automatic finalization.
                    'approved_at' => now(),
                ]
            ));
        }

        $ordered = $results->sortByDesc(fn (Result $result) => (float) $result->final_score)->values();
        $rank = 0;
        $previousScore = null;
        foreach ($ordered as $index => $result) {
            $score = (float) $result->final_score;
            if ($previousScore === null || $score < $previousScore) {
                $rank = $index + 1;
            }
            if (! in_array($result->id, $lockedIds, true)) {
                $result->update(['rank' => $rank]);
            }
            $previousScore = $score;
        }

        return $ordered;
    }

    /**
     * Checks the same account-linked judge completion requirement used by
     * result generation without creating or changing result records.
     */
    public function assertEvaluationsComplete(Competition $competition, int $branchId): void
    {
        $branch = $competition->competitionBranches()->whereKey($branchId)->firstOrFail();

        $registrations = $this->approvedRegistrations($competition, $branch->id);

        if ($registrations->isEmpty()) {
            throw ValidationException::withMessages([
                'branch_id' => 'لا توجد تسجيلات مقبولة مؤهلة لتوليد النتائج في هذا المستوى.',
            ]);
        }

        $this->assertRequiredEvaluationsComplete($registrations, $competition, $branch->id, $this->submittedEvaluations($competition, $branch->id));
    }

    private function approvedRegistrations(Competition $competition, int $branchId): Collection
    {
        return Registration::query()
            ->where('competition_id', $competition->id)
            ->where('branch_id', $branchId)
            ->where('status', 'approved')
            ->with('student')
            ->get();
    }

    private function submittedEvaluations(Competition $competition, int $branchId): Collection
    {
        return Evaluation::query()->where('competition_id', $competition->id)
            ->where('branch_id', $branchId)
            ->where('status', 'submitted')
            ->whereHas('registration', fn ($registration) => $registration
                ->whereColumn('registrations.competition_id', 'evaluations.competition_id')
                ->whereColumn('registrations.branch_id', 'evaluations.branch_id')
                ->whereColumn('registrations.student_id', 'evaluations.student_id')
                ->where('registrations.status', 'approved'))
            ->get()->groupBy('registration_id');
    }

    private function assertRequiredEvaluationsComplete(Collection $registrations, Competition $competition, int $branchId, Collection $evaluations): void
    {
        $assignments = CommitteeStudent::query()
            ->whereHas('committee', fn ($query) => $query->where('competition_id', $competition->id)->where('branch_id', $branchId))
            ->whereHas('registration', fn ($registration) => $registration
                ->where('competition_id', $competition->id)
                ->where('branch_id', $branchId)
                ->where('status', 'approved'))
            ->with(['committee.committeeJudges.user', 'registration.student'])
            ->get()
            ->groupBy('registration_id');

        // Final results may only be created once every platform judge assigned
        // to that registration has submitted a valid evaluation. Existing
        // results are intentionally exempt so regeneration never alters them.
        $failures = [];

        foreach ($registrations as $registration) {
            $registrationId = $registration->id;

            if (Result::query()->where('registration_id', $registrationId)->exists()) {
                continue;
            }

            $studentAssignments = $assignments->get($registrationId, collect());
            $studentName = $registration->student?->full_name ?? "رقم التسجيل {$registrationId}";

            if ($studentAssignments->isEmpty()) {
                $failures[] = "لا يمكن توليد نتيجة الطالب «{$studentName}»: لم يُسند إلى لجنة في هذا المستوى. الإجراء المطلوب: أسند الطالب إلى لجنة مناسبة ثم أرسل تقييم الحكام.";

                continue;
            }

            $judgeAssignments = $studentAssignments
                ->flatMap(fn ($assignment) => $assignment->committee->committeeJudges)
                ->unique('judge_id')
                ->values();
            $requiredJudges = $judgeAssignments->pluck('judge_id')->values();
            $submittedJudges = collect($evaluations->get($registrationId, collect()))
                ->filter(fn (Evaluation $evaluation) => $requiredJudges->contains($evaluation->judge_id))
                ->pluck('judge_id')->unique()->values();
            if ($requiredJudges->isEmpty()) {
                if (! collect($evaluations->get($registrationId, collect()))->contains('judge_id', $competition->created_by)) {
                    $failures[] = "لا يمكن توليد نتيجة الطالب «{$studentName}»: لم يُرسل منظم المسابقة تقييمه بعد. الإجراء المطلوب: أدخل تقييم الطالب من اللجنة المسندة إليه.";
                }

                continue;
            }

            $missingJudgeIds = $requiredJudges->diff($submittedJudges)->values();
            if ($missingJudgeIds->isEmpty()) {
                continue;
            }

            $missingJudges = $judgeAssignments
                ->whereIn('judge_id', $missingJudgeIds)
                ->map(fn ($judge) => $judge->user?->name ?? "الحكم رقم {$judge->judge_id}")
                ->unique()
                ->values()
                ->implode('، ');
            $failures[] = "لا يمكن توليد نتيجة الطالب «{$studentName}»: لم يرسل {$missingJudges} تقييمه بعد. الإجراء المطلوب: اطلب من الحكم إكمال وإرسال التقييم من اللجنة المسندة.";
        }

        if ($failures !== []) {
            throw ValidationException::withMessages(['branch_id' => $failures]);
        }
    }
}
