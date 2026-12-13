<?php

namespace App\Study;

use RuntimeException;

final class InsufficientPracticeQuestions extends RuntimeException
{
    /** @param array<string, int|string> $filters */
    public function __construct(public readonly int $requested, public readonly int $available, public readonly array $filters)
    {
        parent::__construct('Há menos questões disponíveis que o solicitado.');
    }
}
