<?php

declare(strict_types=1);

namespace Laminas\Corpus;

use DateTimeImmutable;
use RuntimeException as RuntimeFailure;

// @mago-expect lint:laminas/no-fully-qualified-docblock-class-like(13)
final class FullyQualifiedDocblockClassLikeCase
{
    /** @var \DateTimeImmutable */
    private DateTimeImmutable $date;

    /** @var \RuntimeException */
    private RuntimeFailure $runtime;

    /**
     * @param \RuntimeException $exception
     * @param array<string, \DateTimeImmutable> $dates
     * @return list<\DateTimeImmutable>
     * @throws \RuntimeException
     * @throws \LogicException
     * @throws \InvalidArgumentException
     */
    public function annotations(RuntimeFailure $exception, array $dates): array
    {
        return $dates;
    }

    /**
     * @param \Laminas\Corpus\FullyQualifiedDocblockClassLikeCase $self
     * @return \DateTimeImmutable|\RuntimeException
     */
    public function currentNamespaceAndUnion(self $self): DateTimeImmutable
    {
        return $self->date;
    }

    /**
     * @param array{
     *     date: \DateTimeImmutable,
     *     runtime: \RuntimeException,
     * } $values
     */
    public function multilineDocblock(array $values): void
    {
    }
}
