<?php

declare(strict_types=1);

namespace Laminas\Corpus;

use RuntimeException;
use Throwable;

// @mago-expect lint:laminas/switch-case(4)
function switchCaseViolations(int $value): int
{
    switch ($value) {
        case 0:
            echo 'missing fall-through comment';
        case 1:
            echo 'documented fall-through';
            // No break
        case 2:
        case 3:
            echo 'empty cases fall through';
            break;
        case 4:
            {
                echo 'wrapped case body';
                break;
            }
        case 5:
            if ($value > 0) {
                return 1;
            } else {
                return 2;
            }
        case 6:
            if ($value > 0) {
                return 1;
            }
        case 7:
            try {
                throw new RuntimeException();
            } catch (Throwable $exception) {
                return 2;
            }
        case 8:
            switch ($value) {
                case 1:
                    return 1;
                default:
                    return 2;
            }
        default:
            echo 'missing final terminator';
    }

    return 0;
}
