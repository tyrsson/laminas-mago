<?php

declare(strict_types=1);

namespace Laminas\Corpus;

use function strlen as StrLen;

// @mago-expect lint:laminas/lowercase-php-function
STRLEN('abc');
// @mago-expect lint:laminas/lowercase-php-function
StrLen('abc');
// @mago-expect lint:laminas/lowercase-php-function
Array_Map(null, []);
// @mago-expect lint:laminas/lowercase-php-function
\STRLEN('abc');
\Probe\STRLEN('abc');
namespace\strlen('abc');
Probe\strlen('abc');
$object->STRLEN('abc');
$object?->STRLEN('abc');
Probe::STRLEN('abc');
new STRLEN();
function STRLEN($x) {}
// @mago-expect lint:laminas/lowercase-php-function
STRLEN(...);
// @mago-expect lint:laminas/lowercase-php-function
STRLEN(...)(1);