<?php

declare(strict_types=1);

namespace Laminas\Corpus;

function nullCoalescePatterns(array $data, ?object $obj, mixed $x, mixed $default): array
{
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $a = isset($x) ? $x : $default;
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $b = isset($x) ? $x : null;
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $c = isset($data['key']) ? $data['key'] : $default;
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $d = isset($obj->prop) ? $obj->prop : $default;
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $e = $x === null ? $default : $x;
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $f = $x !== null ? $x : $default;
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $g = null === $x ? $default : $x;
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $h = null !== $x ? $x : $default;
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $i = $x === null ? $obj->foo() : $x;
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $j = (int) isset($x) ? $x : $default;
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $k = $obj->method() === null ? 1 : $obj->method();
    // @mago-expect lint:laminas/require-null-coalesce-operator
    $l = isset($x) ? $x : $default ?? 'z';

    return [$a, $b, $c, $d, $e, $f, $g, $h, $i, $j, $k, $l];
}
