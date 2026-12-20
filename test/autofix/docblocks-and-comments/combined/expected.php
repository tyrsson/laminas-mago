<?php

declare(strict_types=1);

namespace Fixture;

class CombinedDocblock
{
    /**
     * Summary.
     *
     * @param int $value
     * @return int
     *
     * leading method comment
     */
    public function run(int $value): int
    {
        return $value;
    }
}
