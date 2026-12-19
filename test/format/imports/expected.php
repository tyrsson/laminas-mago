<?php

declare(strict_types=1);

namespace Fixture;

use Alpha\First;
use Vendor\Beta\One;
use Vendor\Beta\Two;
use Zeta\Second;

use function strtoupper;

use const PHP_VERSION;

final class ImportsExample
{
    public function run(string $value): string
    {
        return (
            First::class
                . Second::class
                . One::class
                . Two::class
                . strtoupper($value)
                . PHP_VERSION
        );
    }
}
