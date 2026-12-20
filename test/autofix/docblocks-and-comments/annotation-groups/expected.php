<?php

declare(strict_types=1);

namespace Fixture;

class AnnotationGroups
{
    /**
     * Summary.
     *
     * @internal
     * @deprecated
     *
     * @link https://example.com
     *
     * @param array{
     *     key: string,
     * } $options
     * @return int
     * @throws \RuntimeException
     *
     * @dataProvider provider
     */
    public function run(array $options): int
    {
        return 0;
    }

    /**
     * @param int $value
     * @return int
     */
    public function noDescription(int $value): int
    {
        return $value;
    }

    /**
     * Runs the job.
     *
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
