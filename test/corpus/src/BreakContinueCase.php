<?php

declare(strict_types=1);

namespace Laminas\Corpus;

final class BreakContinueCase
{
    public function loop(int $value): int
    {
        while (true) {
            if ($value === 1) {
                // @mago-expect lint:laminas/no-redundant-break-continue-argument
                break 1;
            }

            if ($value === 2) {
                // @mago-expect lint:laminas/no-redundant-break-continue-argument
                continue 1;
            }

            return $value;
        }
    }
}
