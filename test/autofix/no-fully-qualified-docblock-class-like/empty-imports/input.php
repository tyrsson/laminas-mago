<?php

declare(strict_types=1);

namespace Fixture;

/**
 * @param \RuntimeException $exception
 * @return \LogicException
 */
function emptyImportHeader(\RuntimeException $exception): \LogicException
{
    return new \LogicException($exception->getMessage());
}
