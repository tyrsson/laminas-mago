<?php

declare(strict_types=1);

namespace Laminas\Corpus;

// @mago-expect lint:laminas/docblock-tag-case(3)
final class DocblockTagCase
{
    /** @Param string */
    private string $value = '';

    /** @DataProvider provideValues */
    public static function provideValues(): array
    {
        return [];
    }

    /** @returN int */
    private function getValue(): int
    {
        return 1;
    }
}
