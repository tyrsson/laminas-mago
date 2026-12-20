<?php

declare(strict_types=1);

namespace Fixture;

class DocblockOverlap
{
    /**
     * Property description.
     */
    public int $value = 1; // trailing property comment

    /**
     * For more information, {@see https://example.com
     */
    public function run(): void
    {
    }
}
