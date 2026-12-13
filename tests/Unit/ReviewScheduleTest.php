<?php

use App\Study\ReviewSchedule;
use Carbon\CarbonImmutable;

it('aplica simple-v1 em blocos de 24 horas com vencimento inclusivo, reset e teto', function (): void {
    $schedule = new ReviewSchedule;
    $first = CarbonImmutable::parse('2026-03-07 12:00 America/New_York');
    [$stage, $due] = $schedule->apply(null, null, 'correct', $first);
    expect($stage)->toBe(0)->and($due->toIso8601String())->toBe('2026-03-08T17:00:00+00:00');
    expect($schedule->apply(0, $due, 'correct', $due->subMicrosecond()))->toBe([0, $due]);
    [$stage, $next] = $schedule->apply(0, $due, 'correct', $due);
    expect($stage)->toBe(1)->and($next->equalTo($due->addDays(3)))->toBeTrue();
    [$stage, $next] = $schedule->apply(5, $due, 'correct', $due);
    expect($stage)->toBe(5)->and($next->equalTo($due->addDays(60)))->toBeTrue();
    [$stage, $next] = $schedule->apply(5, $due, 'incorrect', $due->subHours(2));
    expect($stage)->toBe(0)->and($next->equalTo($due->addHours(22)))->toBeTrue();
});

it('reinicia a geração sem adiar a ficha já vencida nem criar ficha inexistente', function (): void {
    $schedule = new ReviewSchedule;
    $publication = [2 => '2026-12-04T09:00:00Z', 3 => '2026-12-05T09:00:00Z'];
    $due = CarbonImmutable::parse('2026-12-03T09:00:00Z');
    [$stage, $next] = $schedule->normalize(4, $due, 1, 3, $publication);
    expect($stage)->toBe(0)->and($next->equalTo($due))->toBeTrue();
    expect($schedule->normalize(null, null, 1, 3, $publication))->toBe([null, null]);
    [$stage, $next] = $schedule->normalize(4, $due->addWeeks(2), 1, 3, $publication);
    expect($stage)->toBe(0)->and($next->toIso8601String())->toBe('2026-12-05T09:00:00+00:00');
});
