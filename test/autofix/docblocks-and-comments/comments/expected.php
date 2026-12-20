<?php

declare(strict_types=1);

namespace Fixture;

class WellFormedComments
{
    /**
     * Property description.
     *
     * trailing property comment
     */
    public int $value = 1;

    /**
     * @var int
     *
     * trailing one-line docblock comment
     */
    public int $other = 2;

    /**
     * Method description.
     *
     * leading method comment
     */
    public function run(): void
    {
        // trailing assignment comment
        $value = 2;
        /* trailing block comment */
        $other = 3;
        /** trailing doc comment */
        $third = 4;
        // standalone comment is allowed
        $value = 5;

        /**
         * comment before statement docblock
         *
         * Statement docblock.
         *
         * comment after statement docblock
         */
        $value = 6;
    }
}
