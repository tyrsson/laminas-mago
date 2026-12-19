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
        $a = isset($x) ? $x : $default;
        $b = isset($x) ? $x : null;
        $c = isset($data['key']) ? $data['key'] : $default;
        $d = isset($other->property) ? $other->property : $default;
        $e = $x === null ? $default : $x;
        $f = $x !== null ? $x : $default;
        $g = null === $x ? $default : $x;
        $h = null !== $x ? $x : $default;
        $i = $x === null ? $other->method() : $x;
        $j = (int) isset($x) ? $x : $default;
        $k = $other?->method() === null ? 1 : $other?->method();
        $l = isset($x) ? $x : $default ?? 'z';
        $m = Holder::$staticProperty === null ? 1 : Holder::$staticProperty;
        $n = Holder::CONSTANT === null ? 1 : Holder::CONSTANT;
        $o = PHP_VERSION === null ? 1 : PHP_VERSION;
        $p = helper() === null ? 1 : helper();
        $q = Holder::make() === null ? 1 : Holder::make();
        $r = $data['key'] === null ? 1 : $data['key'];
        $s = $other?->property === null ? 1 : $other?->property;
        $t = $this->property === null ? 1 : $this->property;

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
