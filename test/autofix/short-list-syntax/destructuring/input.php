<?php

declare(strict_types=1);

namespace Fixture;

function unpackList(array $values): array
{
    list($first, $second) = $values;
    list(, $secondOnly) = $values;
    list($a, list($b, $c)) = [$values, [$values, $values]];
    list ( $spaced , $items ) = $values;
    [$alreadyShort] = $values;

    return [$first, $second, $secondOnly, $a, $b, $c, $spaced, $items, $alreadyShort];
}
