<?php

declare(strict_types=1);

namespace Fixture;

final class EmptyForbiddenDocblocks
{
    /** @expectedException \RuntimeException */
    public function oneLine(): void
    {
    }

    /**
     * @author Jane Doe
     * @package Fixture
     */
    public function multiLine(): void
    {
    }

    /**
     * @api
     *
     * @version 1.0
     */
    public function spacedForbidden(): void
    {
    }

    public function untouched(): void
    {
    }
}
