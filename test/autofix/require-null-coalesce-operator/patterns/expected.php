<?php

declare(strict_types=1);

namespace Fixture;

function helper(): mixed
{
    return null;
}

final class Holder
{
    public static ?int $staticProperty = 1;
    public const CONSTANT = 1;

    public int $property = 1;

    public static function make(): ?int
    {
        return null;
    }

    public function method(): ?int
    {
        return $this->property;
    }

    public function patterns(
        ?self $other,
        array $data,
        mixed $x,
        mixed $y,
        mixed $default,
        bool $flag,
    ): array {
        $a = $x ?? $default;
        $b = $x ?? null;
        $c = $data['key'] ?? $default;
        $d = $other->property ?? $default;
        $e = $x ?? $default;
        $f = $x ?? $default;
        $g = $x ?? $default;
        $h = $x ?? $default;
        $i = $x ?? $other->method();
        $j = $x ?? $default;
        $k = $other?->method() ?? 1;
        $l = $x ?? $default ?? 'z';
        $m = Holder::$staticProperty ?? 1;
        $n = Holder::CONSTANT ?? 1;
        $o = PHP_VERSION ?? 1;
        $p = helper() ?? 1;
        $q = Holder::make() ?? 1;
        $r = $data['key'] ?? 1;
        $s = $other?->property ?? 1;
        $t = $this->property ?? 1;

        $cleanA = isset($x, $y) ? $x : $default;
        $cleanB = ! isset($x) ? $x : $default;
        $cleanC = isset($x) && $y ? $x : $default;
        $cleanD = isset($x) ? $y : $default;
        $cleanE = $x === null ? $x : $default;
        $cleanF = $x === null ? $default : ($x);
        $cleanG = isset($x) ?: $default;
        $cleanH = ($x) === null ? $default : $x;
        $cleanI = $x ?? $default;
        $cleanJ = $flag && $x === null ? $default : $x;

        return [
            $a, $b, $c, $d, $e, $f, $g, $h, $i, $j, $k, $l, $m,
            $n, $o, $p, $q, $r, $s, $t, $cleanA, $cleanB, $cleanC, $cleanD,
            $cleanE, $cleanF, $cleanG, $cleanH, $cleanI, $cleanJ,
        ];
    }
}
