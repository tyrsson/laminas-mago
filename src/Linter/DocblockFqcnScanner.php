<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter;

use function count;
use function ltrim;
use function preg_match;
use function rtrim;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function strpos;
use function strspn;
use function strtolower;
use function substr;

final class DocblockFqcnScanner
{
    /**
     * @return list<array{start: int, end: int, name: string}>
     */
    public function scan(string $docblock, int $baseOffset): array
    {
        $references = [];
        $lines      = $this->lines($docblock, $baseOffset);
        $lineCount  = count($lines);

        for ($lineIndex = 0; $lineIndex < $lineCount; $lineIndex++) {
            $line    = $lines[$lineIndex];
            $content = $line['content'];
            $indent  = strspn($content, " \t");
            $trimmed = substr($content, $indent);
            $offset  = $line['offset'] + $indent;

            if ($trimmed === '' || $trimmed[0] !== '@') {
                continue;
            }

            $matches = [];

            if (preg_match('/^@[A-Za-z_\\\\][A-Za-z0-9_\\\\:-]*/', $trimmed, $matches) !== 1) {
                continue;
            }

            $tag       = strtolower($matches[0]);
            $tagLength = strlen($matches[0]);
            $valueAt   = $tagLength + strspn($trimmed, " \t", $tagLength);

            if ($valueAt >= strlen($trimmed)) {
                continue;
            }

            if ($this->usesLeadingTypeExpression($tag)) {
                if ($trimmed[$valueAt] === '$') {
                    continue;
                }

                $type = $this->typeExpression($trimmed, $valueAt);

                if ($type['end'] <= $valueAt && ! $type['continuation']) {
                    continue;
                }

                if (! $type['continuation']) {
                    $this->scanFqcnRange($trimmed, $valueAt, $type['end'], $offset, $references);
                    continue;
                }

                $virtual = substr($trimmed, $valueAt);
                $map     = [];
                $base    = $offset + $valueAt;

                for ($index = 0, $length = strlen($virtual); $index < $length; $index++) {
                    $map[] = $base + $index;
                }

                $nextLine     = $lineIndex + 1;
                $continuation = true;

                while ($continuation && $nextLine < $lineCount) {
                    $next        = $lines[$nextLine];
                    $nextIndent  = strspn($next['content'], " \t");
                    $nextTrimmed = substr($next['content'], $nextIndent);
                    $nextOffset  = $next['offset'] + $nextIndent;

                    if ($nextTrimmed !== '' && $nextTrimmed[0] === '@') {
                        break;
                    }

                    $nextLine++;

                    if ($nextTrimmed === '') {
                        continue;
                    }

                    $virtual .= ' ';
                    $map[]   = $nextOffset;

                    for ($index = 0, $length = strlen($nextTrimmed); $index < $length; $index++) {
                        $virtual .= $nextTrimmed[$index];
                        $map[]   = $nextOffset + $index;
                    }

                    $type         = $this->typeExpression($virtual, 0);
                    $continuation = $type['continuation'];
                }

                $type = $this->typeExpression($virtual, 0);

                if ($type['end'] > 0) {
                    $this->scanFqcnRange($virtual, 0, $type['end'], 0, $references, $map);
                }

                $lineIndex = $nextLine - 1;
                continue;
            }

            if ($this->usesWholeValueTypeExpressions($tag)) {
                $this->scanFqcnRange($trimmed, $valueAt, strlen($trimmed), $offset, $references);
            }
        }

        return $references;
    }

    /**
     * @return list<array{content: string, offset: int}>
     */
    private function lines(string $docblock, int $baseOffset): array
    {
        $length = strlen($docblock);
        $lines  = [];
        $offset = 0;
        $index  = 0;

        while (true) {
            $newline    = strpos($docblock, "\n", $offset);
            $lineEnd    = $newline === false ? $length : $newline;
            $rawLine    = substr($docblock, $offset, $lineEnd - $offset);
            $rawLine    = rtrim($rawLine, "\r");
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

            $content = rtrim(substr($inner, $contentAt));

            if ($content !== '') {
                $lines[] = [
                    'content' => $content,
                    'offset'  => $baseOffset + $offset + $innerStart + $contentAt,
                ];
            }

            if ($newline === false) {
                break;
            }

            $offset = $newline + 1;
            $index++;
        }

        return $lines;
    }

    private function usesLeadingTypeExpression(string $tag): bool
    {
        if (
            preg_match('/^@(?:phpstan-|psalm-)?param(?:-out|-closure-this)?$/', $tag) === 1
            || preg_match('/^@(?:phpstan-|psalm-)?return$/', $tag) === 1
            || preg_match('/^@(?:phpstan-|psalm-)?var$/', $tag) === 1
            || preg_match('/^@(?:phpstan-|psalm-)?throws?$/', $tag) === 1
            || preg_match('/^@property(?:-read|-write)?$/', $tag) === 1
            || $tag === '@mixin'
        ) {
            return true;
        }

        return (
            preg_match(
                '/^@(?:(?:phpstan-|psalm-)?(?:extends|implements|use)|template-(?:extends|implements|use))$/',
                $tag,
            ) === 1
        );
    }

    private function usesWholeValueTypeExpressions(string $tag): bool
    {
        if (
            $tag === '@method'
            || preg_match('/^@template(?:-(?:covariant|contravariant))?$/', $tag) === 1
            || preg_match('/^@(?:phpstan-|psalm-)?(?:type|import-type)$/', $tag) === 1
            || preg_match('/^@(?:phpstan-|psalm-)?assert(?:-if-(?:true|false))?$/', $tag) === 1
        ) {
            return true;
        }

        return $tag === '@type';
    }

    /**
     * @return array{end: int, continuation: bool}
     */
    private function typeExpression(string $content, int $start): array
    {
        $length = strlen($content);
        $depth  = 0;
        $quote  = null;
        $index  = $start;

        while ($index < $length) {
            $char = $content[$index];

            if ($quote !== null) {
                if ($char === '\\') {
                    $index += 2;
                    continue;
                }

                if ($char === $quote) {
                    $quote = null;
                }

                $index++;
                continue;
            }

            if ($char === '\'' || $char === '"') {
                $quote = $char;
                $index++;
                continue;
            }

            if ($char === '(' || $char === '{' || $char === '[' || $char === '<') {
                $depth++;
                $index++;
                continue;
            }

            if ($char === ')' || $char === '}' || $char === ']' || $char === '>') {
                if ($depth > 0) {
                    $depth--;
                }

                $index++;
                continue;
            }

            if (($char === ' ' || $char === "\t") && $depth === 0) {
                $next = $index + strspn($content, " \t", $index);

                if ($next >= $length) {
                    return ['end' => $index, 'continuation' => false];
                }

                $previous = $this->previousNonWhitespace($content, $index, $start);
                $nextChar = $content[$next];

                if (
                    $nextChar === '|'
                    || $nextChar === '&'
                    || $nextChar === ':'
                    || $previous === '|'
                    || $previous === '&'
                    || $previous === ':'
                ) {
                    $index = $next;
                    continue;
                }

                return ['end' => $index, 'continuation' => false];
            }

            $index++;
        }

        $last = $this->previousNonWhitespace($content, $length, $start);

        return [
            'end' => $index,
            'continuation' =>
                $depth > 0
                    || $quote !== null
                    || $last === '|'
                    || $last === '&'
                    || $last === ':',
        ];
    }

    private function previousNonWhitespace(string $content, int $index, int $start): ?string
    {
        for ($position = $index - 1; $position >= $start; $position--) {
            if ($content[$position] !== ' ' && $content[$position] !== "\t") {
                return $content[$position];
            }
        }

        return null;
    }

    /**
     * @param list<array{start: int, end: int, name: string}> $references
     * @param list<int>|null $offsetMap
     */
    private function scanFqcnRange(
        string $content,
        int $start,
        int $end,
        int $contentOffset,
        array &$references,
        ?array $offsetMap = null,
    ): void {
        $index = $start;

        while ($index < $end) {
            $char = $content[$index];

            if ($char === '\'' || $char === '"') {
                $index = $this->skipQuoted($content, $index, $end);
                continue;
            }

            if ($char !== '\\' || $this->isIdentifierCharacter($content, $index - 1, $start)) {
                $index++;
                continue;
            }

            $after = $index + 1;

            if ($after >= $end || ! $this->isIdentifierStart($content[$after])) {
                $index++;
                continue;
            }

            $position = $after + 1;

            while ($position < $end) {
                if ($this->isIdentifierPart($content[$position])) {
                    $position++;
                    continue;
                }

                if (
                    $content[$position] === '\\'
                    && ($position + 1) < $end
                    && $this->isIdentifierStart($content[$position + 1])
                ) {
                    $position += 2;
                    continue;
                }

                break;
            }

            $name = substr($content, $index + 1, $position - $index - 1);

            if ($name !== '') {
                $globalStart = $offsetMap === null ? $contentOffset + $index : $offsetMap[$index];
                $globalEnd   = $offsetMap === null
                    ? $contentOffset + $position
                    : $offsetMap[$position - 1] + 1;

                $references[] = [
                    'start' => $globalStart,
                    'end'   => $globalEnd,
                    'name'  => ltrim($name, '\\'),
                ];
            }

            $index = $position;
        }
    }

    private function skipQuoted(string $content, int $start, int $end): int
    {
        $quote = $content[$start];
        $index = $start + 1;

        while ($index < $end) {
            if ($content[$index] === '\\') {
                $index += 2;
                continue;
            }

            if ($content[$index] === $quote) {
                return $index + 1;
            }

            $index++;
        }

        return $end;
    }

    private function isIdentifierCharacter(string $content, int $index, int $start): bool
    {
        if ($index < $start) {
            return false;
        }

        return $this->isIdentifierPart($content[$index]) || $content[$index] === '\\';
    }

    private function isIdentifierStart(string $char): bool
    {
        return (
            ($char >= 'A' && $char <= 'Z')
                || ($char >= 'a' && $char <= 'z')
                || $char === '_'
        );
    }

    private function isIdentifierPart(string $char): bool
    {
        return $this->isIdentifierStart($char) || ($char >= '0' && $char <= '9');
    }
}
