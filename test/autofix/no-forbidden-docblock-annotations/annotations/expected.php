<?php

declare(strict_types=1);

namespace Fixture;

/**
 * Summary.
 *
 * @internal
 *
 * @see https://example.com
 */
final class ForbiddenDocblockAnnotations
{
    /**
     * Summary.
     *
     * @param int $value
     * @return int
     */
    public function run(int $value): int
    {
        return $value;
    }

    /**
     * Description.
     *
     * @link https://example.com
     */
    public function linksAndForbidden(): void
    {
    }
}
