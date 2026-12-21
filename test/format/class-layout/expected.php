<?php

declare(strict_types=1);

namespace Fixture;

final class LayoutExample
{
    public const string LABEL = 'x';

    public function run(array $items): string
    {
        $first = $items[0] ?? '';
        if ($first !== '') {
            return strtoupper((string) $first);
        } elseif (count($items) > 1) {
            return 'multi';
        }

        return $this->build($items, $first);
    }

    private function build(array $items, string $label): string
    {
        return implode(', ', [$label, ...$items]);
    }
}
