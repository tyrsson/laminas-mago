<?php

declare(strict_types=1);

namespace Fixture;

use function strlen;

/**
 * @param \RuntimeException $exception
 * @return int
 */
function typedImportHeader(\RuntimeException $exception): int
{
    return strlen($exception->getMessage());
}
