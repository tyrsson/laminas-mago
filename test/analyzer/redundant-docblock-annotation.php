<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\TestAsset\Analyzer;

final class RedundantDocblockDummy
{
    /** @var string */
    private string $simple = '';

    /** @var non-empty-string */
    private string $narrow = 'x';

    /** @var int|string */
    private int|string $union = 0;

    /** @var ?string */
    private ?string $nullableProperty = null;

    /** @var int */
    private $untyped = 0;

    /**
     * @param int $a
     * @param non-empty-string $b
     * @return string
     */
    public function method(int $a, string $b): string
    {
        return $b . (string) $a;
    }

    /**
     * @return int|string
     */
    public function noNativeDocblock(int|string $value): int|string
    {
        return $value;
    }

    /**
     * @param int|string $value
     * @return int|string
     */
    public function unionTypes(int|string $value): int|string
    {
        return $value;
    }

    /**
     * @param int|null $value
     * @return ?string
     */
    public function nullable(?int $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    public function noDocblock(int $value): int
    {
        return $value;
    }
}

/**
 * @param int $x
 * @param non-empty-string $y
 * @return int
 */
function redundant_docblock_function(int $x, string $y): int
{
    return $x + strlen($y);
}

/**
 * @param int $untyped
 * @return int
 */
function untyped_redundant_docblock($untyped)
{
    return $untyped;
}

interface RedundantDocblockInterface
{
    /**
     * @param int $value
     * @return int
     */
    public function transform(int $value): int;
}

trait RedundantDocblockTrait
{
    /** @var string */
    private string $traitProperty = '';

    /**
     * @param int $value
     * @return int
     */
    public function traitMethod(int $value): int
    {
        return $value;
    }
}

final class RedundantTraitConsumer
{
    use RedundantDocblockTrait;
}

enum RedundantDocblockEnum: string
{
    case One = 'one';

    /**
     * @param string $value
     * @return string
     */
    public function echoValue(string $value): string
    {
        return $value;
    }
}

final class PromotedDocblockDummy
{
    /**
     * @param int $promoted
     * @param non-empty-string $refined
     */
    public function __construct(
        private int $promoted,
        private string $refined,
    ) {
    }
}
