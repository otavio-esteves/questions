<?php

namespace App\Editorial\Import;

use RuntimeException;

final class ImportRejected extends RuntimeException
{
    public function __construct(public readonly string $codeName, public readonly string $field = '$', public readonly ?string $questionId = null)
    {
        parent::__construct($codeName);
    }
}
