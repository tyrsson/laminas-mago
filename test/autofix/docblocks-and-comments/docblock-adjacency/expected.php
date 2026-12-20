<?php

declare(strict_types=1);

namespace Fixture;

class DocblockAdjacency
{
    /**
     * Property description.
     *
     * trailing property comment
     */
    public int $value = 1;

    /**
     * Direct first.
     *
     * trailing for first
     */
    public int $first = 2;
    /**
     * Direct second.
     */
    public int $second = 3;

    /**
     * @var int
     *
     * trailing block
     */
    public int $third = 4;

    /**
     * Doc one.
     *
     * trailing doc
     */
    public int $fourth = 5;

    // trailing before a docblock
    public int $plain = 6;
    /**
     * Method description.
     */
    public function run(): void
    {
        // belongs to before
        $before = 7;
        /**
         * Statement docblock.
         *
         * trailing after statement docblock
         */
        $after = 8;

        /**
         * standalone before statement docblock
         *
         * Statement docblock two.
         */
        $value = 9;

        /**
         * First statement docblock.
         *
         * standalone between docblocks
         */
        /**
         * Second statement docblock.
         */
        $value = 10;
    }
}
