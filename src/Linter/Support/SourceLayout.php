<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Support;

use function count;
use function strlen;
use function strpos;
use function strspn;
use function substr;
use function trim;

/**
 * Precomputed line boundaries for one source file.
 */
final class SourceLayout
{
    public readonly int $length;

    /** @var list<int> */
    private array $lineStarts;

    public function __construct(
        public readonly string $contents,
    ) {
        $this->length = strlen($contents);
        $lineStarts   = [0];
        $offset       = 0;

        while (($newline = strpos($contents, "\n", $offset)) !== false) {
            $offset       = $newline + 1;
            $lineStarts[] = $offset;
        }

        $this->lineStarts = $lineStarts;
    }

    public function lineStart(int $offset): int
    {
        return $this->lineStarts[$this->lineIndex($offset)];
    }

    public function lineEnd(int $offset): int
    {
        $index = $this->lineIndex($offset);

        return isset($this->lineStarts[$index + 1]) ? $this->lineStarts[$index + 1] - 1 : $this->length;
    }

    public function isStandalone(int $offset): bool
    {
        $lineStart = $this->lineStart($offset);

        return trim(substr($this->contents, $lineStart, $offset - $lineStart)) === '';
    }

    public function indentationAt(int $offset): string
    {
        $lineStart = $this->lineStart($offset);
        $prefix    = substr($this->contents, $lineStart, $offset - $lineStart);

        return substr($prefix, 0, strspn($prefix, " \t"));
    }

    private function lineIndex(int $offset): int
    {
        $low    = 0;
        $high   = count($this->lineStarts) - 1;
        $result = 0;

        while ($low <= $high) {
            $middle = ($low + $high) >> 1;

            if ($this->lineStarts[$middle] <= $offset) {
                $result = $middle;
                $low    = $middle + 1;
                continue;
            }

            $high = $middle - 1;
        }

        return $result;
    }
}
