<?php

declare(strict_types=1);

namespace Fixture;

/**
 * Summary mentioning @Param in text and {@inheritdoc}.
 *
 * @param string $value
 * @return void
 * @inheritDoc
 * @inheritDoc
 * @inheritDoc
 * @dataProvider provideData
 * @coversDefaultClass \Fixture\Example
 * @coversDefaultClass \Fixture\Example
 * @property-read string $name
 * @property-write string $other
 * @customTag value
 * {@inheritdoc}
 * @see https://example.com
 * @expectedException \RuntimeException
 */
final class TagCaseFixture
{
    /**
     * @var string
     * @return string
     */
    private string $value = '';

    /** @var int */
    private int $count = 0;

    /**
     * @param string $x
     * @return void
     */
    public function helper(string $x): void {}
}
