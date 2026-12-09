<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\Result;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EvaluationWriteService
{
    public function write(int $competitionId, array $registrationIds, callable $callback): mixed
    {
        return DB::transaction(function () use ($competitionId, $registrationIds, $callback) {
            $competition = Competition::query()->whereKey($competitionId)->lockForUpdate()->firstOrFail();
            app(CompetitionLifecycleService::class)->assertAllowsEvaluation($competition);
            if (Result::query()->whereIn('registration_id', $registrationIds)->lockForUpdate()->first()) {
                throw ValidationException::withMessages([
                    'registration_id' => 'لا يمكن تعديل التقييم بعد توليد النتيجة النهائية للطالب.',
                ]);
            }

            return $callback();
        });
    }
}
