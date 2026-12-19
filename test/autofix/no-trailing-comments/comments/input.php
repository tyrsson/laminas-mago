<?php

declare(strict_types=1);

namespace Fixture;

class TrailingComments
{
    public int $value = 1; // trailing property comment

    public function run(): void
    {
        $value = 2; // trailing assignment comment
        $other = 3; /* trailing block comment */
        $third = 4; /** trailing doc comment */
        // standalone comment is allowed
        $value = 5;
    }
}
