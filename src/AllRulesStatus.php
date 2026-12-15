<?php

declare(strict_types=1);

namespace Laminas\Example;

enum AllRulesStatus: string
{
    case Ready = 'ready';
    case Done  = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Ready => 'Ready',
            self::Done  => 'Done',
        };
    }
}
