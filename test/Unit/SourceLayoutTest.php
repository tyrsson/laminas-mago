<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tests;

use Laminas\MagoExtension\Linter\Support\SourceLayout;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function strpos;

final class SourceLayoutTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int, int, int}>
     */
    public static function provideLineQueries(): iterable
    {
        yield 'empty' => ['', 0, 0, 0];
        yield 'single line without newline' => ['abc', 0, 0, 3];
        yield 'offset inside single line' => ['abc', 2, 0, 3];
        yield 'first of two lines' => ["a\nbc\n", 0, 0, 1];
        yield 'second of two lines' => ["a\nbc\n", 3, 2, 4];
        yield 'newline belongs to its line' => ["a\nbc\n", 4, 2, 4];
        yield 'trailing empty line' => ["a\nbc\n", 5, 5, 5];
        yield 'crlf line' => ["a\r\nb", 3, 3, 4];
        yield 'crlf line end keeps carriage return' => ["a\r\nb", 0, 0, 2];
    }

    #[DataProvider('provideLineQueries')]
    public function testLineBoundaries(string $contents, int $offset, int $expectedStart, int $expectedEnd): void
    {
        $layout = new SourceLayout($contents);

        self::assertSame($expectedStart, $layout->lineStart($offset));
        self::assertSame($expectedEnd, $layout->lineEnd($offset));
    }

    public function testStandaloneAndIndentation(): void
    {
        $contents = "    /**\n     * Summary.\n     */\n    \$value = 1; // trailing\n";
        $layout   = new SourceLayout($contents);

        $docblock = 4;
        $trailing = strpos($contents, '// trailing');

        if ($trailing === false) {
            throw new RuntimeException('Unable to locate trailing comment in source fixture.');
        }

        self::assertTrue($layout->isStandalone($docblock));
        self::assertSame('    ', $layout->indentationAt($docblock));
        self::assertFalse($layout->isStandalone($trailing));
    }
}
