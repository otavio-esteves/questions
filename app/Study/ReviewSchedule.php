<?php

namespace App\Study;

use Carbon\CarbonImmutable;

final class ReviewSchedule
{
    private const DAYS = [1, 3, 7, 14, 30, 60];

    /**
     * @param  array<int, string>  $publicationDates
     * @return array{?int, ?CarbonImmutable}
     */
    public function normalize(?int $stage, ?CarbonImmutable $due, int $from, int $through, array $publicationDates): array
    {
        if ($due !== null && $through > $from) {
            $stage = 0;
            foreach ($publicationDates as $generation => $date) {
                if ($generation > $from && $generation <= $through) {
                    $reset = CarbonImmutable::parse($date)->utc()->addHours(24);
                    $due = $due->min($reset);
                }
            }
        }

        return [$stage, $due];
    }

    /** @return array{int, CarbonImmutable} */
    public function apply(?int $stage, ?CarbonImmutable $due, string $outcome, CarbonImmutable $time): array
    {
        $time = $time->utc();
        if ($stage === null || $due === null || $outcome === 'incorrect') {
            return [0, $time->addHours(24)];
        }

        if ($time->lt($due)) {
            return [$stage, $due];
        }

        $next = min($stage + 1, count(self::DAYS) - 1);

        return [$next, $time->addHours(self::DAYS[$next] * 24)];
    }
}
