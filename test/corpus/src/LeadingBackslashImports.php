<?php

declare(strict_types=1);

namespace Laminas\Corpus;

// @mago-expect lint:laminas/no-leading-backslash-in-import
use \DateTimeImmutable;
// @mago-expect lint:laminas/no-leading-backslash-in-import
use function \strlen;
// @mago-expect lint:laminas/no-leading-backslash-in-import
use const \PHP_VERSION;
// @mago-expect lint:laminas/no-leading-backslash-in-import
use \Vendor\Package\{Alpha, Beta as BetaAlias};
// @mago-expect lint:laminas/no-leading-backslash-in-import(2)
use \Vendor\Multi\One, \Vendor\Multi\Two as TwoAlias;
use Vendor\Clean;

final class LeadingBackslashImports
{
    public function values(): array
    {
        return [
            DateTimeImmutable::class,
            strlen('example'),
            PHP_VERSION,
            Alpha::class,
            BetaAlias::class,
            One::class,
            TwoAlias::class,
            Clean::class,
        ];
    }
}
