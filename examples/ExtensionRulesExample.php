<?php

declare(strict_types=1);

namespace Laminas\Example;

use function strtoupper;

final class ExtensionRulesExample
{
    use AllRulesBehaviorTrait;
    use AllRulesFormattingTrait;

    public const string FALLBACK = 'fallback';

    public int $calls = 0;

    /**
     * Demonstrates extension rules with a well-formed docblock.
     *
     * Standalone comments remain separate from the docblock.
     *
     * @param array{int, int} $items
     */
    public function describe(array $items, string|null $fallback = null): string
    {
        [$first, $second] = $items;
        $label = $fallback ?? self::FALLBACK;

        if ($first === $second && $label !== '') {
            return $label;
        } elseif ($first !== 0) {
            return strtoupper($label . (string) $first);
        }

        foreach ($items as $item) {
            if ($item === 0) {
                continue;
            }

            $this->calls += 1;
            break;
        }

        return (string) $second;
    }

    public function greeting(): string
    {
        return $this->formatLabel($this->traitGreeting());
    }
}
