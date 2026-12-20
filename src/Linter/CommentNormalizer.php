<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter;

use Mago\Sdk\Syntax\TriviaKind;

use function array_map;
use function array_slice;
use function count;
use function ltrim;
use function rtrim;
use function str_starts_with;
use function strlen;
use function strspn;
use function substr;
use function trim;

/**
 * Normalizes the content lines of PHP comments across all comment trivia kinds.
 *
 * @type Line = array{start: int, end: int, content: string}
 */
final class CommentNormalizer
{
    private readonly DocblockLines $docblockLines;

    public function __construct()
    {
        $this->docblockLines = new DocblockLines();
    }

    /**
     * @return list<string>
     */
    public function contents(string $text, TriviaKind $kind): array
    {
        return array_map(
            static fn(array $line): string => $line['content'],
            $this->lines($text, 0, $kind),
        );
    }

    /**
     * @return list<Line>
     */
    public function lines(string $text, int $baseOffset, TriviaKind $kind): array
    {
        if ($kind === TriviaKind::SingleLineComment) {
            return [$this->lineComment($text, $baseOffset, 2)];
        }

        if ($kind === TriviaKind::HashComment) {
            return [$this->lineComment($text, $baseOffset, 1)];
        }

        if ($kind === TriviaKind::DocBlockComment) {
            $lines = [];

            foreach ($this->docblockLines->parse($text, $baseOffset) as $line) {
                $lines[] = [
                    'start'   => $line['contentStart'],
                    'end'     => $line['contentStart'] + strlen($line['content']),
                    'content' => $line['content'],
                ];
            }

            return $this->trimBlankLines($lines);
        }

        return $this->blockLines($text, $baseOffset);
    }

    /**
     * @return Line
     */
    private function lineComment(string $text, int $baseOffset, int $prefixLength): array
    {
        $body    = substr($text, $prefixLength);
        $leading = strspn($body, " \t");
        $content = trim($body);
        $start   = $baseOffset + $prefixLength + $leading;

        return [
            'start'   => $start,
            'end'     => $start + strlen($content),
            'content' => $content,
        ];
    }

    /**
     * @return list<Line>
     */
    private function blockLines(string $text, int $baseOffset): array
    {
        $body   = substr($text, 2, -2);
        $source = new Source($body);
        $lines  = [];

        if ($source->length === 0) {
            return [];
        }

        $lineStart = 0;

        while ($lineStart < $source->length) {
            $lineEnd = $source->lineEnd($lineStart);
            $rawLine = rtrim(substr($body, $lineStart, $lineEnd - $lineStart), "\r");
            $trimmed = ltrim($rawLine, " \t");
            $leading = strlen($rawLine) - strlen($trimmed);
            $content = trim($rawLine);
            $offset  = $leading;

            if (str_starts_with($content, '*')) {
                $content = substr($content, 1);
                $offset++;

                if (str_starts_with($content, ' ')) {
                    $content = substr($content, 1);
                    $offset++;
                }
            }

            $content = rtrim($content);
            $start   = $baseOffset + 2 + $lineStart + $offset;

            $lines[] = [
                'start'   => $start,
                'end'     => $start + strlen($content),
                'content' => $content,
            ];

            if ($lineEnd >= $source->length) {
                break;
            }

            $lineStart = $lineEnd + 1;
        }

        return $this->trimBlankLines($lines);
    }

    /**
     * @param list<Line> $lines
     * @return list<Line>
     */
    private function trimBlankLines(array $lines): array
    {
        $start = 0;
        $end   = count($lines);

        while ($start < $end && trim($lines[$start]['content']) === '') {
            $start++;
        }

        while ($end > $start && trim($lines[$end - 1]['content']) === '') {
            $end--;
        }

        return array_slice($lines, $start, $end - $start);
    }
}
