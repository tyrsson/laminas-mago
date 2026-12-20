<?php

declare(strict_types=1);

namespace Fixture;

class AnnotationGroups
{
    /**
     * Summary.
     *
     *
     * @throws \RuntimeException
     * @param array{
     *     key: string,
     * } $options
     * @return int
     *
     * @deprecated
     * @dataProvider provider
     * @internal
     *
     * @link https://example.com
     */
    public function run(array $options): int
    {
        return 0;
    }

    /**
     *
     * @param int $value
     *
     * @return int
     *
     */
    public function noDescription(int $value): int
    {
        return $value;
    }

    /**
     * Runs the job.
     * @internal
     */
    public function missingDescriptionSpacing(): void
    {
    }

    /**
     * @param int $value
     * @return int
     */
    public function alreadyNormalized(int $value): int
    {
        return $value;
    }
}
