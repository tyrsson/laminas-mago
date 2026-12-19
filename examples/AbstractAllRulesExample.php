<?php

declare(strict_types=1);

namespace Laminas\Example;

abstract class AbstractAllRulesExample implements AllRulesContractInterface
{
    abstract public function abstractMethod(): string;

    abstract public function version(): string;

    final public function finalMethod(): string
    {
        return 'final';
    }
}
