<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Laminas\MagoExtension\Linter\Source;
use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\TriviaKind;

use function count;
use function preg_match;
use function rtrim;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function strpos;
use function strspn;
use function substr;
use function trim;

final class NoForbiddenDocblockAnnotationsRule implements Rule
{
    /** @var array<string, true> */
    private const array FORBIDDEN_ANNOTATIONS = [
        '@api'                            => true,
        '@author'                         => true,
        '@category'                       => true,
        '@copyright'                      => true,
        '@created'                        => true,
        '@license'                        => true,
        '@package'                        => true,
        '@subpackage'                     => true,
        '@version'                        => true,
        '@expectedException'              => true,
        '@expectedExceptionCode'          => true,
        '@expectedExceptionMessage'       => true,
        '@expectedExceptionMessageRegExp' => true,
    ];

    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/no-forbidden-docblock-annotations',
            name: 'No forbidden docblock annotations',
            description: 'Disallows forbidden PHPDoc and PHPUnit docblock annotations from the Laminas coding standard.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    public function lint(LintContext $context): void
    {
        $source = new Source($context->file->contents);

        foreach ($context->file->getTrivia() as $trivia) {
            if ($trivia->kind !== TriviaKind::DocBlockComment) {
                continue;
            }

            $base        = $trivia->span->start;
            $length      = $trivia->span->length();
            $docblock    = substr($source->contents, $base, $length);
            $lines       = $this->parseLines($docblock, $base);
            $annotations = $this->annotations($lines);
            $forbidden   = [];

            foreach ($annotations as $annotation) {
                if (! isset(self::FORBIDDEN_ANNOTATIONS[$annotation['name']])) {
                    continue;
                }

                $forbidden[] = $annotation;
            }

            if ($forbidden === []) {
                continue;
            }

            $edits = $this->edits($source, $base, $length, $lines, $forbidden);

            foreach ($forbidden as $index => $annotation) {
                $span = new Span($annotation['tagStart'], $annotation['tagStart'] + strlen($annotation['name']));

                $issue = Issue::new('Use of annotation ' . $annotation['name'] . ' is forbidden.', $span)
                    ->withHelp('Remove the forbidden ' . $annotation['name'] . ' annotation.');

                foreach ($edits[$index] ?? [] as $edit) {
                    $issue = $issue->withEdit($edit);
                }

                $context->report($issue);
            }
        }
    }

    /**
     * @return list<array{lineStart: int, next: int, content: string, tag: null|string, tagStart: null|int}>
     */
    private function parseLines(string $docblock, int $base): array
    {
        $length = strlen($docblock);
        $lines  = [];
        $offset = 0;
        $index  = 0;

        while (true) {
            $newline    = strpos($docblock, "\n", $offset);
            $lineEnd    = $newline === false ? $length : $newline;
            $rawLine    = substr($docblock, $offset, $lineEnd - $offset);
            $rawNoCr    = rtrim($rawLine, "\r");
            $innerStart = 0;

            if ($index === 0 && str_starts_with($rawNoCr, '/**')) {
                $innerStart = 3;
            }

            $innerEnd = strlen($rawNoCr);

            if (str_ends_with($rawNoCr, '*/')) {
                $innerEnd -= 2;
            }

            $inner     = substr($rawNoCr, $innerStart, $innerEnd - $innerStart);
            $innerLen  = strlen($inner);
            $contentAt = strspn($inner, " \t");

            if ($contentAt < $innerLen && $inner[$contentAt] === '*') {
                $contentAt++;

                if ($contentAt < $innerLen && $inner[$contentAt] === ' ') {
                    $contentAt++;
                }
            }

            $content  = rtrim(substr($inner, $contentAt));
            $tag      = null;
            $tagStart = null;

            if ($content !== '' && $content[0] === '@') {
                $matches = [];

                if (preg_match('/^@[A-Za-z_\\\\][A-Za-z0-9_\\\\:-]*/', $content, $matches) === 1) {
                    $tag      = $matches[0];
                    $tagStart = $base + $offset + $innerStart + $contentAt;
                }
            }

            $next = $newline === false ? $length : $newline + 1;

            $lines[] = [
                'lineStart' => $base + $offset,
                'next'      => $base + $next,
                'content'   => $content,
                'tag'       => $tag,
                'tagStart'  => $tagStart,
            ];

            if ($newline === false) {
                break;
            }

            $offset = $next;
            $index++;
        }

        return $lines;
    }

    /**
     * @param list<array{lineStart: int, next: int, content: string, tag: null|string, tagStart: null|int}> $lines
     * @return list<array{name: string, tagStart: int, startLine: int, endLine: int}>
     */
    private function annotations(array $lines): array
    {
        $annotations = [];
        $count       = count($lines);
        $index       = 0;

        while ($index < $count) {
            $line = $lines[$index];

            if ($line['tag'] === null || $line['tagStart'] === null) {
                $index++;
                continue;
            }

            $start = $index;
            $end   = $index;
            $index++;

            while ($index < $count && $lines[$index]['tag'] === null) {
                if ($lines[$index]['content'] !== '') {
                    $end = $index;
                }

                $index++;
            }

            $annotations[] = [
                'name'      => $line['tag'],
                'tagStart'  => $line['tagStart'],
                'startLine' => $start,
                'endLine'   => $end,
            ];
        }

        return $annotations;
    }

    /**
     * @param list<array{lineStart: int, next: int, content: string, tag: null|string, tagStart: null|int}> $lines
     * @param list<array{name: string, tagStart: int, startLine: int, endLine: int}>                        $forbidden
     * @return array<int, list<TextEdit>>
     */
    private function edits(Source $source, int $base, int $length, array $lines, array $forbidden): array
    {
        $docEnd         = $base + $length;
        $firstLineStart = $source->lineStart($base);
        $lastLineEnd    = $source->lineEnd($docEnd - 1);
        $prefix         = substr($source->contents, $firstLineStart, $base - $firstLineStart);
        $suffix         = substr($source->contents, $docEnd, $lastLineEnd - $docEnd);
        $standalone     = trim($prefix) === '' && trim($suffix) === '';
        $removed        = [];

        foreach ($forbidden as $annotation) {
            for ($line = $annotation['startLine']; $line <= $annotation['endLine']; $line++) {
                $removed[$line] = true;
            }
        }

        $hasRemainingContent = false;

        foreach ($lines as $index => $line) {
            if (isset($removed[$index])) {
                continue;
            }

            if ($line['content'] !== '') {
                $hasRemainingContent = true;
                break;
            }
        }

        if (! $hasRemainingContent) {
            if (! $standalone) {
                return [0 => [TextEdit::delete(new Span($base, $docEnd))]];
            }

            return $this->wholeDocblockEdits($source, $base, $docEnd, $lines, $forbidden);
        }

        $lineCount = count($lines);

        if (
            ! $standalone
            || $lineCount < 2
            || $lines[0]['content'] !== ''
            || $lines[$lineCount - 1]['content'] !== ''
        ) {
            return [];
        }

        $delete       = $removed;
        $interiorLast = $lineCount - 2;

        foreach ($forbidden as $annotation) {
            $next = $annotation['endLine'] + 1;

            while ($next <= $interiorLast && ! isset($removed[$next]) && $lines[$next]['content'] === '') {
                $delete[$next] = true;
                $next++;
            }
        }

        $lastNonblank = null;

        foreach ($lines as $index => $line) {
            if (isset($removed[$index])) {
                continue;
            }

            if ($line['content'] !== '') {
                $lastNonblank = $index;
            }
        }

        if ($lastNonblank !== null) {
            $removedAfterLast = false;

            for ($index = $lastNonblank + 1; $index <= $interiorLast; $index++) {
                if (isset($removed[$index])) {
                    $removedAfterLast = true;
                    break;
                }
            }

            if ($removedAfterLast) {
                for ($index = $lastNonblank + 1; $index <= $interiorLast; $index++) {
                    $delete[$index] = true;
                }
            }
        }

        $edits    = [];
        $interval = [];
        $index    = 1;

        while ($index <= $interiorLast) {
            if (! isset($delete[$index])) {
                $index++;
                continue;
            }

            $start = $index;

            while (($index + 1) <= $interiorLast && isset($delete[$index + 1])) {
                $index++;
            }

            $interval[] = [$start, $index];
            $index++;
        }

        foreach ($interval as [$startLine, $endLine]) {
            $members = [];

            foreach ($forbidden as $forbiddenIndex => $annotation) {
                if ($annotation['startLine'] < $startLine || $annotation['startLine'] > $endLine) {
                    continue;
                }

                $members[] = $forbiddenIndex;
            }

            $last = count($members) - 1;

            foreach ($members as $position => $forbiddenIndex) {
                $chunkStart = $position === 0 ? $startLine : $forbidden[$forbiddenIndex]['startLine'];
                $chunkEnd   = $position === $last
                    ? $endLine
                    : $forbidden[$members[$position + 1]]['startLine'] - 1;

                if ($chunkEnd < $chunkStart) {
                    continue;
                }

                $edits[$forbiddenIndex][] = TextEdit::delete(
                    new Span($lines[$chunkStart]['lineStart'], $lines[$chunkEnd]['next']),
                );
            }
        }

        return $edits;
    }

    /**
     * @param list<array{lineStart: int, next: int, content: string, tag: null|string, tagStart: null|int}> $lines
     * @param list<array{name: string, tagStart: int, startLine: int, endLine: int}>                        $forbidden
     * @return array<int, list<TextEdit>>
     */
    private function wholeDocblockEdits(
        Source $source,
        int $base,
        int $docEnd,
        array $lines,
        array $forbidden,
    ): array {
        $fullStart = $source->lineStart($base);
        $fullEnd   = $this->lineEndIncludingNewline($source, $docEnd - 1);
        $edits     = [];
        $last      = count($forbidden) - 1;

        foreach ($forbidden as $index => $annotation) {
            $chunkStart = $index === 0 ? $fullStart : $lines[$annotation['startLine']]['lineStart'];
            $chunkEnd   = $index === $last
                ? $fullEnd
                : $lines[$forbidden[$index + 1]['startLine']]['lineStart'];

            if ($chunkEnd > $chunkStart) {
                $edits[$index][] = TextEdit::delete(new Span($chunkStart, $chunkEnd));
            }
        }

        return $edits;
    }

    private function lineEndIncludingNewline(Source $source, int $offset): int
    {
        $lineEnd = $source->lineEnd($offset);

        return $lineEnd < $source->length ? $lineEnd + 1 : $lineEnd;
    }
}
