<?php

declare(strict_types=1);

namespace Laminas\Corpus;

final class CleanSyntaxCase
{
    public function choose(int $value, array $values): string
    {
        [$first] = $values;

        if ($value === 1) {
            return (string) $first;
        } elseif ($value === 2) {
            foreach ($values as $item) {
                if ($item === null) {
                    break;
                }

                if ($item === false) {
                    continue;
                }
            }

            return 'two';
        }

        return 'other';
    }
}
