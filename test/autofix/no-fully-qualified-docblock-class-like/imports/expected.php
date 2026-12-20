<?php

declare(strict_types=1);

namespace Laminas\Corpus;

use DateTimeImmutable;
use RuntimeException as RuntimeFailure;
use InvalidArgumentException;
use LogicException;

final class FullyQualifiedDocblockClassLikeCase
{
    /** @var DateTimeImmutable */
    private DateTimeImmutable $date;

    /** @var RuntimeFailure */
    private RuntimeFailure $runtime;

    /**
     * @param RuntimeFailure $exception
     * @param array<string, DateTimeImmutable> $dates
     * @return list<DateTimeImmutable>
     * @throws RuntimeFailure
     * @throws LogicException
     * @throws InvalidArgumentException
     */
    public function annotations(RuntimeFailure $exception, array $dates): array
    {
        return $dates;
    }

    /**
     * @param FullyQualifiedDocblockClassLikeCase $self
     * @return DateTimeImmutable|RuntimeFailure
     */
    public function currentNamespaceAndUnion(self $self): DateTimeImmutable
    {
        return $self->date;
    }

    /**
     * @param array{
     *     date: DateTimeImmutable,
     *     runtime: RuntimeFailure,
     * } $values
     */
    public function multiline(array $values): void
    {
    }
}
