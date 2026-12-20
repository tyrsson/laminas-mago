<?php

declare(strict_types=1);

namespace Fixture\Safety;

class DocblockTrailingSafety
{
    /**
     * Summary.
     */

    public int $value = 1; // trailing after blank line

    /** @var int */

    public int $other = 2; /* block trailing after blank line */
}
