<?php

declare(strict_types=1);

namespace Fixture;

function unpackList(array $values): array
{
    [$first, $second] = $values;
    [, $secondOnly] = $values;
    [$a, [$b, $c]] = [$values, [$values, $values]];
    [ $spaced , $items ] = $values;
    [$alreadyShort] = $values;

    return [$first, $second, $secondOnly, $a, $b, $c, $spaced, $items, $alreadyShort];
}
