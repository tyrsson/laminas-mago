<?php

declare(strict_types=1);

namespace Fixture;

/**
 * Summary.
 *
 * @internal
 *
 * @see https://example.com
 * @author Jane Doe
 *
 * @package Fixture
 */
final class ForbiddenDocblockAnnotations
{
    /**
     * Summary.
     *
     * @param int $value
     * @author Jane Doe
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
     * @license MIT
     * @copyright Example
     */
    public function linksAndForbidden(): void
    {
    }
}
