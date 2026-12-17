<?php

declare(strict_types=1);

namespace Laminas\Corpus;

trait TraitDeclarations
{
    // @mago-expect lint:laminas/member-visibility
    function traitNoVisibility(): void
    {
    }

    public function traitWithVisibility(): void
    {
    }
}
