<?php

declare(strict_types=1);

namespace Laminas\Corpus;

// @mago-expect lint:laminas/forbidden-comments(11)
final class ForbiddenCommentsCase
{
    /**
     * Created by John Doe.
     * Class ForbiddenCommentsCase
     * User: jsmith
     * Time: 12:00
     * Value getter.
     * My constructor.
     * private constructor.
     */
    public function documented(): void
    {
        // constructor.
        // Created by Jane Doe.
        // private constructor.
        // Not forbidden.
        /* Value setter. */
        # Date: 2024-01-01
        /*
         * Created by Block Author.
         */
        $value = 1;
    }
}
