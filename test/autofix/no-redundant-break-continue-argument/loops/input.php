<?php

declare(strict_types=1);

namespace Fixture;

function loops(int $value): void
{
    foreach ([1, 2, 3] as $item) {
        if ($item === 1) {
            continue 1;
        }

        if ($item === 2) {
            break 1;
        }
    }

    while ($value > 0) {
        $value--;

        if ($value === 1) {
            CONTINUE  1;
        }

        if ($value === 2) {
            BREAK 1 ;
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
