<?php

declare(strict_types=1);

namespace Laminas\Corpus;

function cleanNullCoalescePatterns(array $data, mixed $x, mixed $y, mixed $default): array
{
    $a = isset($x, $y) ? $x : $default;
    $b = ! isset($x) ? $x : $default;
    $c = isset($x) && $y ? $x : $default;
    $d = isset($x) ? $y : $default;
    $e = $x === null ? $x : $default;
    $f = $x === null ? $default : ($x);
    $g = isset($x) ?: $default;
    $h = ($x) === null ? $default : $x;
    $i = $x ?? $default;
    $j = $a && $x === null ? $default : $x;

    return [$a, $b, $c, $d, $e, $f, $g, $h, $i, $j];
}
