<?php

declare(strict_types=1);

namespace Fixture;

function casts(mixed $value): array
{
    return [
        ( int ) $value,
        (string ) $value,
        ( float) $value,
        (array) $value,
        ( BOOL ) $value,
        (object) $value,
    ];
}
