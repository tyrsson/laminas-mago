<?php

declare(strict_types=1);

namespace Fixture;

class DocblockAdjacency
{
    /**
     * Property description.
     */
    public int $value = 1; // trailing property comment

    /**
     * Direct first.
     */
    public int $first = 2; // trailing for first
    /**
     * Direct second.
     */
    public int $second = 3;

    /** @var int */
    public int $third = 4; /* trailing block */

    /** Doc one. */
    public int $fourth = 5; /** trailing doc */

    public int $plain = 6; // trailing before a docblock
    /**
     * Method description.
     */
    public function run(): void
    {
        $before = 7; // belongs to before
        /** Statement docblock. */
        $after = 8; // trailing after statement docblock

        // standalone before statement docblock
        /**
         * Statement docblock two.
         */
        $value = 9;

        /**
         * First statement docblock.
         */
        // standalone between docblocks
        /**
         * Second statement docblock.
         */
        $value = 10;
    }
}
