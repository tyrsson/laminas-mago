<?php

declare(strict_types=1);

/**
 * @param \RuntimeException $exception
 * @return \Throwable
 */
function fullyQualifiedDocblockGlobal(\RuntimeException $exception): \Throwable
{
    return $exception;
}
