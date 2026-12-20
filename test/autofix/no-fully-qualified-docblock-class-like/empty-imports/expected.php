<?php

declare(strict_types=1);

namespace Fixture;

use LogicException;
use RuntimeException;

/**
 * @param RuntimeException $exception
 * @return LogicException
 */
function emptyImportHeader(\RuntimeException $exception): \LogicException
{
    return new \LogicException($exception->getMessage());
}
