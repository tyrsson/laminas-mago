<?php

declare(strict_types=1);

namespace Laminas\Corpus;

class AllowOnlyWellFormedCommentsCase
{
    public int $value = 1;

    public function run(): void
    {
        // @mago-expect lint:laminas/allow-only-well-formed-comments
        $value = 2; // trailing assignment comment

        // @mago-expect lint:laminas/allow-only-well-formed-comments
        $value = 3; /* trailing block comment */

        // @mago-expect lint:laminas/allow-only-well-formed-comments
        $value = 4; /** trailing doc comment */
    }
}
