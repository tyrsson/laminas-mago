<?php

declare(strict_types=1);

namespace Laminas\Corpus;

use Throwable;

if ($a) {
    $x = 1;
}

if ($a);
if ($b) $x = 1;
if ($a) {
    ;
}

if ($a):
    $x = 1;
elseif ($b):
    $y = 2;
else:
    $z = 3;
endif;

switch ($a) {
    case 1:
        break;
    default:
        break;
}

switch ($b):
    case 1:
        break;
    default:
        break;
endswitch;

$m = match ($a) {
    default => 1,
};

try {
    $x = 1;
} catch (Throwable $e) {
} finally {
    $x = 2;
}
