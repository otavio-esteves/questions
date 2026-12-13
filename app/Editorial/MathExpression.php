<?php

namespace App\Editorial;

use League\CommonMark\Node\Inline\AbstractStringContainer;

final class MathExpression extends AbstractStringContainer
{
    public function __construct(string $literal, public readonly bool $display)
    {
        parent::__construct($literal);
    }
}
