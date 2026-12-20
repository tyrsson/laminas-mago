<?php

declare(strict_types=1);

namespace Laminas\Corpus;

final class CleanDocblockTagCase
{
    /** @var string */
    private string $value = '';

    /**
     * Summary mentioning @Param in text and {@inheritdoc}.
     *
     * @param string $value
     * @return void
     *
     * @inheritDoc
     * @dataProvider provideValues
     * @coversDefaultClass CleanDocblockTagCase
     * @customTag value
     */
    public function run(string $value): void {}

    /** @dataProvider provideValues */
    public static function provideValues(): array
    {
        return [];
    }
}
