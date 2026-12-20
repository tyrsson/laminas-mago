<?php

declare(strict_types=1);

namespace Fixture;

/**
 * Summary mentioning @Param in text and {@inheritdoc}.
 *
 * @Param string $value
 * @return void
 * @inheritDoc
 * @INHERITDOC
 * @inheritdoc
 * @DataProvider provideData
 * @coversDefaultClass \Fixture\Example
 * @COVERSDEFAULTCLASS \Fixture\Example
 * @property-read string $name
 * @PROPERTY-WRITE string $other
 * @customTag value
 * {@inheritdoc}
 * @see https://example.com
 * @ExpectedException \RuntimeException
 */
final class TagCaseFixture
{
    /**
     * @var string
     * @Return string
     */
    private string $value = '';

    /** @VAR int */
    private int $count = 0;

    /**
     * @param string $x
     * @returN void
     */
    public function helper(string $x): void {}
}
