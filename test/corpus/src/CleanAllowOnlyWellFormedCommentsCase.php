<?php

declare(strict_types=1);

namespace Laminas\Corpus;

class CleanAllowOnlyWellFormedCommentsCase
{
    /**
     * Property description.
     */
    public int $value = 1;

    public function run(): void
    {
        // standalone assignment comment
        $value = 2;
        $other = 3;
        /* standalone block comment */
        $other++;

        /**
         * Statement docblock.
         */
        $value = 4;
    }
}
