<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter;

use function preg_match;
use function rtrim;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function strspn;
use function substr;

/**
 * Parses docblocks into normalized content lines and annotation names.
 *
 * @type AnnotationName = array{name: string, length: int}
 * @type ParsedLine = array{lineStart: int, next: int, contentStart: int, content: string}
 */
final class DocblockLines
{
    private const string ANNOTATION_PATTERN = '/^@[A-Za-z_\\\\][A-Za-z0-9_\\\\:-]*/';

    /**
     * @return AnnotationName|null
     */
    public static function annotationName(string $content): array|null
    {
        if ($content === '' || $content[0] !== '@') {
            return null;
        }

        $matches = [];

        if (preg_match(self::ANNOTATION_PATTERN, $content, $matches) !== 1) {
            return null;
        }

        return [
            'name'   => $matches[0],
            'length' => strlen($matches[0]),
        ];
    }

    /**
     * @return list<ParsedLine>
     */
    public function parse(string $docblock, int $baseOffset = 0): array
    {
        if ($docblock === '' || substr($docblock, 3, -2) === '') {
            return [];
        }

        $source    = new Source($docblock);
        $length    = $source->length;
        $lines     = [];
        $lineStart = 0;
        $index     = 0;

        while ($lineStart < $length) {
            $lineEnd    = $source->lineEnd($lineStart);
            $rawLine    = rtrim(substr($docblock, $lineStart, $lineEnd - $lineStart), "\r");
            $innerStart = 0;

            if ($index === 0 && str_starts_with($rawLine, '/**')) {
                $innerStart = 3;
            }

            $innerEnd = strlen($rawLine);

            if (str_ends_with($rawLine, '*/')) {
                $innerEnd -= 2;
            }

            $inner     = substr($rawLine, $innerStart, $innerEnd - $innerStart);
            $innerLen  = strlen($inner);
            $contentAt = strspn($inner, " \t");

            if ($contentAt < $innerLen && $inner[$contentAt] === '*') {
                $contentAt++;

                if ($contentAt < $innerLen && $inner[$contentAt] === ' ') {
                    $contentAt++;
                }
            }

            $content       = rtrim(substr($inner, $contentAt));
            $nextLineStart = $lineEnd < $length ? $lineEnd + 1 : $length;

            $lines[] = [
                'lineStart'    => $baseOffset + $lineStart,
                'next'         => $baseOffset + $nextLineStart,
                'contentStart' => $baseOffset + $lineStart + $innerStart + $contentAt,
                'content'      => $content,
            ];

            if ($lineEnd >= $length) {
                break;
            }

            $lineStart = $lineEnd + 1;
            $index++;
        }

        return $lines;
    }
}
