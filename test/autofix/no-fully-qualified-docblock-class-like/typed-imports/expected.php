<?php

declare(strict_types=1);

namespace Fixture;

use RuntimeException;

use function strlen;

/**
 * @param RuntimeException $exception
 * @return int
 */
function typedImportHeader(\RuntimeException $exception): int
{
    return strlen($exception->getMessage());
}
