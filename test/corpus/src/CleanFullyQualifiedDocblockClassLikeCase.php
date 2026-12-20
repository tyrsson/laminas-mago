<?php

declare(strict_types=1);

namespace Laminas\Corpus;

use Vendor\Thing as DateTimeImmutable;

/**
 * @param DateTimeImmutable $value
 * @return DateTimeImmutable
 */
function cleanDocblockReference(DateTimeImmutable $value): DateTimeImmutable
{
    return $value;
}

/**
 * Fully qualified collision cases are allowed.
 *
 * @param \DateTimeImmutable $date
 * @return array<string, \DateTimeImmutable>
 */
function collidingDocblockReference(\DateTimeImmutable $date): array
{
    return ['date' => $date];
}

/**
 * @see \DateTimeImmutable
 */
function docblockSeeReference(): void
{
}

final class RuntimeException
{
}

/**
 * @param \RuntimeException $exception
 */
function definedClassCollision(\RuntimeException $exception): void
{
}
