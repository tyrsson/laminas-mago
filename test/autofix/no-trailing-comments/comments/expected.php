<?php

declare(strict_types=1);

namespace Fixture;

class TrailingComments
{
    // trailing property comment
    public int $value = 1;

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
    }
}
