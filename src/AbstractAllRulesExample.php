<?php

declare(strict_types=1);

namespace Laminas\Example;

abstract class AbstractAllRulesExample
{
    abstract public function abstractMethod(): string;

    final public function finalMethod(): string
    {
        return 'final';
    }
}
