<?php

declare(strict_types=1);

namespace Fixture;

class WellFormedComments
{
    /**
     * Property description.
     */
    public int $value = 1; // trailing property comment

    /** @var int */
    public int $other = 2; // trailing one-line docblock comment

    /**
     * Method description.
     */
    // leading method comment
    public function run(): void
    {
        $value = 2; // trailing assignment comment
        $other = 3; /* trailing block comment */
        $third = 4; /** trailing doc comment */
        // standalone comment is allowed
        $value = 5;

        // comment before statement docblock
        /**
         * Statement docblock.
         */
        // comment after statement docblock
        $value = 6;
    }
}
