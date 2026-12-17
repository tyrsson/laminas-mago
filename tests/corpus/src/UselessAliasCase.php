<?php

declare(strict_types=1);

namespace Laminas\Corpus;

// @mago-expect lint:laminas/no-useless-alias
use DateTime as DateTime;
// @mago-expect lint:laminas/no-useless-alias
use Vendor\Package\Foo as Foo;
// @mago-expect lint:laminas/no-useless-alias
use function strlen as strlen;
// @mago-expect lint:laminas/no-useless-alias
use const PHP_VERSION as PHP_VERSION;
// @mago-expect lint:laminas/no-useless-alias
use Vendor\Group\{Alpha as Alpha, Beta as BetaAlias};

use DateTimeImmutable as Immutable;
use Vendor\Package\Bar as BarAlias;
