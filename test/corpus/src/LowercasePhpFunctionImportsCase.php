<?php

declare(strict_types=1);

namespace Laminas\Corpus\LowercaseImports;

// @mago-expect lint:laminas/lowercase-php-function
use function STRLEN;
// @mago-expect lint:laminas/lowercase-php-function
use function Array_Map;
// @mago-expect lint:laminas/lowercase-php-function
use function STRTOUPPER as UpperText;
// @mago-expect lint:laminas/no-leading-backslash-in-import
use function \STRTOLOWER;
