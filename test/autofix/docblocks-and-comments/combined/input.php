<?php

declare(strict_types=1);

namespace Fixture;

class CombinedDocblock
{
    /**
     * Summary.
     *
     * @return int
     * @param int $value
     */
    // leading method comment
    public function run(int $value): int
    {
        return $value;
    }
}
