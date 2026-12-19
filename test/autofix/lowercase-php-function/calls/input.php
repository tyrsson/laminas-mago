<?php

declare(strict_types=1);

namespace Fixture;

function helper(): mixed
{
    return null;
}

function calls(?object $object): array
{
    return [
        STRLEN('abc'),
        Array_Map(null, []),
        \STRTOUPPER('abc'),
        \STRLEN('abc'),
        STRLEN(...),
        STRLEN(...)(1),
        \Fixture\STRLEN('abc'),
        namespace\strlen('abc'),
        $object->STRLEN('abc'),
        $object?->STRLEN('abc'),
        Fixture::STRLEN('abc'),
        new STRLEN(),
        strlen('abc'),
    ];
}
