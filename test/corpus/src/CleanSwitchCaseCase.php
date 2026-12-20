<?php

declare(strict_types=1);

namespace Laminas\Corpus;

use RuntimeException;
use Throwable;

function cleanSwitchCase(int $value): int
{
    switch ($value) {
        case 0:
            return 0;
        case 1:
            echo 'deliberate fall-through';
            // Deliberate fall-through
        case 2:
        case 3:
            echo 'shared case body';
            break;
        case 4:
            if ($value > 0) {
                return 1;
            }

            // Deliberate fall-through
        case 5:
            try {
                throw new RuntimeException();
            } catch (Throwable $exception) {
                return 2;
            }
        case 6:
            switch ($value) {
                case 1:
                    return 1;
                default:
                    return 2;
            }
        default:
            throw new RuntimeException();
    }
}
