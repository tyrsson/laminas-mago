<?php

declare(strict_types=1);

namespace Laminas\Corpus;

interface InterfaceDeclarations
{
    // @mago-expect lint:laminas/member-visibility
    function interfaceNoVisibility(): void;

    public function interfaceWithVisibility(): void;
}
