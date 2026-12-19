<?php

declare(strict_types=1);

namespace Laminas\Example;

trait AllRulesFormattingTrait
{
    public function formatLabel(string $value): string
    {
        return '[' . $value . ']';
    }
}
