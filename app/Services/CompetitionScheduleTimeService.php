<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

class CompetitionScheduleTimeService
{
    public function isValidTimezone(string $timezone): bool
    {
        return $timezone === 'UTC' || in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true);
    }

    /** Convert organizer wall-clock fields into the UTC instants stored by the application. */
    public function convertInputDates(array $data): array
    {
        $timezone = $data['organizer_timezone'] ?? '';
        if (! is_string($timezone) || ! $this->isValidTimezone($timezone)) {
            throw ValidationException::withMessages(['organizer_timezone' => 'اختر منطقة زمنية صالحة بصيغة IANA.']);
        }

        foreach (['registration_start_date', 'registration_end_date', 'exam_start_date', 'exam_end_date'] as $field) {
            $data[$field] = $this->toUtc($data[$field], $timezone, $field);
        }

        return $data;
    }

    private function toUtc(string $value, string $timezone, string $field): CarbonImmutable
    {
        try {
            $zone = new DateTimeZone($timezone);
            $local = CarbonImmutable::parse($value, 'UTC');
            $wall = $local->format('Y-m-d H:i:s');
            $naiveEpoch = CarbonImmutable::parse($wall, 'UTC')->getTimestamp();
            $offsets = [];
            foreach ($zone->getTransitions($naiveEpoch - 172800, $naiveEpoch + 172800) ?: [] as $transition) {
                $offsets[(int) $transition['offset']] = true;
            }
            $offsets[$zone->getOffset($local->setTimezone($timezone))] = true;

            $candidates = [];
            foreach (array_keys($offsets) as $offset) {
                $candidate = CarbonImmutable::createFromTimestampUTC($naiveEpoch - (int) $offset);
                if ($candidate->setTimezone($timezone)->format('Y-m-d H:i:s') === $wall) {
                    $candidates[$candidate->getTimestamp()] = $candidate;
                }
            }
            if (count($candidates) !== 1) {
                throw new \UnexpectedValueException('The local time is missing or ambiguous.');
            }

            return array_values($candidates)[0];
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => 'هذا الوقت غير موجود أو ملتبس بسبب تغيير التوقيت الصيفي. اختر وقتًا آخر.']);
        }
    }
}
