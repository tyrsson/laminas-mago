<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\TestAsset\Analyzer;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * @implements IteratorAggregate<int, string>
 */
final class CleanDocblockDummy implements IteratorAggregate
{
    /** @var non-empty-string */
    private string $narrow = 'x';

    /** @var list<string> */
    private array $items = [];

    /** @var int */
    private $untyped = 0;

    /**
     * @param non-empty-string $a
     * @param list<string> $items
     * @return non-empty-string
     */
    public function refine(string $a, array $items): string
    {
        $this->items = $items;

        return $a;
    }

    /**
     * @param array<string, int> $values
     * @return array<string, int>
     */
    public function shapes(array $values): array
    {
        return $values;
    }

    /**
     * @return Traversable<int, string>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    public function noDocblock(int $value): int
    {
        return $value;
    }
}

/**
 * @param non-empty-string $x
 * @return non-empty-string
 */
function clean_refinement_function(string $x): string
{
    return $x;
}

class CleanDocblockParent
{
    /**
     * @return non-empty-string
     */
    public function inherited(): string
    {
        return 'value';
    }
}

final class CleanDocblockChild extends CleanDocblockParent
{
    /** @inheritDoc */
    public function inherited(): string
    {
        return 'value';
    }
}
