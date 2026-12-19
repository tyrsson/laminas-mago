<?php

declare(strict_types=1);

namespace Fixture;

use function strtoupper;
use const PHP_VERSION;
use Zeta\Second;
use Alpha\First;
use Vendor\{Beta\One, Beta\Two};

final class ImportsExample
{
    public function run(string $value): string
    {
        return First::class
            . Second::class
            . One::class
            . Two::class
            . strtoupper($value)
            . PHP_VERSION;
    }
}
