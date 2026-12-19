<?php

declare(strict_types=1);

namespace Fixture;

function loops(int $value): void
{
    foreach ([1, 2, 3] as $item) {
        if ($item === 1) {
            continue;
        }

        if ($item === 2) {
            break;
        }
    }

    while ($value > 0) {
        $value--;

        if ($value === 1) {
            continue;
        }

        if ($value === 2) {
            break;
        }
    }

    foreach ([1, 2] as $outer) {
        foreach ([3, 4] as $inner) {
            if ($inner === 4) {
                break 2;
            }
        }
    }
}
