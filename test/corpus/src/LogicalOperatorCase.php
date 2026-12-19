<?php

declare(strict_types=1);

namespace Laminas\Corpus;

// @mago-expect lint:laminas/no-logical-and-or
$a and $b;
// @mago-expect lint:laminas/no-logical-and-or
$a AND $b;
// @mago-expect lint:laminas/no-logical-and-or
$a or $b;
// @mago-expect lint:laminas/no-logical-and-or
$a OR $b;
$a xor $b;
$a && $b;
$a || $b;
// @mago-expect lint:laminas/no-logical-and-or
(include 'x') and $b;
// @mago-expect lint:laminas/no-logical-and-or
$a = true and false;
