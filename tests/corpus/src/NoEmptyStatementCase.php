<?php

declare(strict_types=1);

namespace Laminas\Corpus;

use Throwable;

// @mago-expect lint:laminas/no-empty-statement
if ($a) {
}

// @mago-expect lint:laminas/no-empty-statement
if ($b) {
    // comment only
}

if ($c) {
    $x = 1;
// @mago-expect lint:laminas/no-empty-statement
} elseif ($d) {
// @mago-expect lint:laminas/no-empty-statement
} else {
}

// @mago-expect lint:laminas/no-empty-statement
if ($a):
endif;

if ($a):
    $x = 1;
// @mago-expect lint:laminas/no-empty-statement
elseif ($b):
// @mago-expect lint:laminas/no-empty-statement
else:
endif;

// @mago-expect lint:laminas/no-empty-statement
switch ($a) {
}

// @mago-expect lint:laminas/no-empty-statement
switch ($b):
endswitch;

// @mago-expect lint:laminas/no-empty-statement
$m = match ($a) {
};

// @mago-expect lint:laminas/no-empty-statement
$m2 = match ($a) {
    // comment only
};

// @mago-expect lint:laminas/no-empty-statement
try {
} catch (Throwable $e) {
// @mago-expect lint:laminas/no-empty-statement
} finally {
}
