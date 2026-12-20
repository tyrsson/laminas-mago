<?php

declare(strict_types=1);

namespace Laminas\Corpus;

// @mago-expect lint:laminas/docblocks-and-comments
final class DocblockAnnotationGroupsCase
{
    /**
     * Summary.
     *
     * @return int
     * @internal
     *
     * @param int $value
     */
    public function unordered(int $value): int
    {
        return $value;
    }
}
