<?php

declare(strict_types=1);

namespace Laminas\Corpus;

class DocblocksAndCommentsCase
{
    public int $value = 1;

    public function run(): void
    {
        // @mago-expect lint:laminas/docblocks-and-comments
        $value = 2; // trailing assignment comment

        // @mago-expect lint:laminas/docblocks-and-comments
        $value = 3; /* trailing block comment */

        // @mago-expect lint:laminas/docblocks-and-comments
        $value = 4; /** trailing doc comment */
    }
}
