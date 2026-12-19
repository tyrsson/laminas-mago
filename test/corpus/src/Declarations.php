<?php

declare(strict_types=1);

namespace Laminas\Corpus;

abstract class Declarations
{
    // @mago-expect lint:laminas/single-property-declaration
    public int $one = 1, $two = 2;

    // @mago-expect lint:laminas/member-visibility, lint:laminas/no-var-property
    var string $legacy;

    // @mago-expect lint:laminas/member-visibility
    readonly int $readonlyNoVisibility;

    // @mago-expect lint:laminas/member-visibility
    static $staticNoVisibility;

    // @mago-expect lint:laminas/single-constant-declaration
    public const A = 'a', B = 'b';

    // @mago-expect lint:laminas/member-visibility
    const NO_VISIBILITY = 'x';

    // @mago-expect lint:laminas/member-visibility
    final const FINAL_NO_VISIBILITY = 'y';

    public function withVisibility(): void
    {
    }

    // @mago-expect lint:laminas/member-visibility
    function noVisibility(): void
    {
    }

    // @mago-expect lint:laminas/member-visibility
    abstract function abstractNoVisibility(): void;

    // @mago-expect lint:laminas/member-visibility
    static function staticNoVisibilityMethod(): void
    {
    }
}
