<?php

declare(strict_types=1);

namespace Laminas\Corpus;

use RuntimeException;

class CleanDocblocksAndCommentsCase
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

    /**
     * Summary.
     *
     * @internal
     *
     * @param array{
     *     key: string,
     * } $options
     * @return int
     * @throws RuntimeException
     *
     * @dataProvider provider
     */
    public function normalizedDocblock(array $options): int
    {
        return 0;
    }
}
