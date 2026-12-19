<?php

declare(strict_types=1);

namespace Laminas\Corpus;

final class ShortListCase
{
    public function unpack(array $values): array
    {
        // @mago-expect lint:laminas/short-list-syntax
        list($first, $second) = $values;

        return [$first, $second];
    }
}
