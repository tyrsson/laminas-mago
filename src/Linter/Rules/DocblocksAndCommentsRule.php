<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Laminas\MagoExtension\Linter\DocblockNormalizer;
use Laminas\MagoExtension\Linter\Source;
use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\Trivia;
use Mago\Sdk\Syntax\TriviaKind;

use function array_reverse;
use function array_slice;
use function count;
use function ksort;
use function ltrim;
use function preg_split;
use function rtrim;
use function str_contains;
use function str_repeat;
use function str_starts_with;
use function strlen;
use function strspn;
use function substr;
use function substr_count;
use function substr_replace;
use function trim;

final class DocblocksAndCommentsRule implements Rule
{
    private readonly DocblockNormalizer $docblockNormalizer;

    public function __construct()
    {
        $this->docblockNormalizer = new DocblockNormalizer();
    }

    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/docblocks-and-comments',
            name: 'Docblocks and comments',
            description: 'Enforces Laminas docblock annotation order, spacing and one-line property docblocks, disallows trailing comments, and merges standalone line comments into adjacent docblocks.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Program, NodeKind::PlainProperty, NodeKind::HookedProperty],
        );
    }

    public function lint(LintContext $context): void
    {
        if ($context->node->kind !== NodeKind::Program) {
            return;
        }

        $trivia = $context->file->getTrivia();

        if ($trivia === []) {
            return;
        }

        $source        = new Source($context->file->contents);
        $contents      = $source->contents;
        $comments      = [];
        $commentStarts = [];

        foreach ($trivia as $item) {
            $start                 = $item->span->start;
            $commentStarts[$start] = true;
            $comments[]            = [
                'trivia' => $item,
                'start'  => $start,
                'end'    => $item->span->end,
                'text'   => substr($contents, $start, $item->span->length()),
                'kind'   => $item->kind,
            ];
        }

        $propertyDocblocks = $this->propertyDocblockStarts($context, $source, $comments);
        $handled           = [];

        foreach ($comments as $docIndex => $comment) {
            if (isset($handled[$docIndex])) {
                continue;
            }

            if ($comment['kind'] !== TriviaKind::DocBlockComment) {
                continue;
            }

            $lineStart = $source->lineStart($comment['start']);
            $prefix    = substr($contents, $lineStart, $comment['start'] - $lineStart);

            if (trim($prefix) !== '') {
                continue;
            }

            $group              = $this->docblockGroup($source, $comments, $commentStarts, $docIndex, $handled);
            $handled[$docIndex] = true;

            if ($group !== null) {
                foreach ([...$group['before'], ...$group['after'], ...$group['trailing']] as $index) {
                    $handled[$index] = true;
                }
            }

            $indent             = $source->indentationAt($comment['start']);
            $contentLines       = $this->docblockNormalizer->contentLines($comment['text']);
            $isPropertyDocblock = isset($propertyDocblocks[$comment['start']]);

            if ($group === null) {
                $normalized = $this->docblockNormalizer->normalize($contentLines);
                $collapse =
                    $isPropertyDocblock
                    && $this->shouldCollapsePropertyDocblock($comment['text'], $normalized);

                if ($normalized === $contentLines && ! $collapse) {
                    continue;
                }

                if ($collapse) {
                    $issue = Issue::new(
                        'Multi-line property docblocks with single-line content must be written on one line.',
                        $comment['trivia']->span,
                    )
                        ->withHelp('Rewrite the property docblock as a one-line comment.')
                        ->withEdit(TextEdit::replace(
                            $comment['trivia']->span,
                            '/** ' . ltrim($normalized[0]) . ' */',
                        ));
                } else {
                    $issue = Issue::new(
                        'Docblock annotation groups and spacing must follow the Laminas standard.',
                        $comment['trivia']->span,
                    )
                        ->withHelp('Reorder annotations into the Laminas groups and normalize docblock blank lines.')
                        ->withEdit(TextEdit::replace(
                            $comment['trivia']->span,
                            $this->docblockNormalizer->render($normalized, $indent),
                        ));
                }

                $context->report($issue);
                continue;
            }

            $before = [];

            foreach ($group['before'] as $index) {
                foreach ($this->commentLines($comments[$index]['text'], $comments[$index]['kind']) as $line) {
                    $before[] = $line;
                }
            }

            $after = [];

            foreach ([...$group['after'], ...$group['trailing']] as $index) {
                foreach ($this->commentLines($comments[$index]['text'], $comments[$index]['kind']) as $line) {
                    $after[] = $line;
                }
            }

            $standaloneIndices = [...$group['before'], ...$group['after']];
            $firstIndex        = $standaloneIndices[0] ?? $group['trailing'][0];
            $message           = $standaloneIndices === []
                ? 'Trailing comments are not allowed.'
                : 'Comments next to a docblock must be merged into the docblock.';
            $normalized  = $this->docblockNormalizer->normalize($contentLines);
            $mergedLines = $this->buildMergedLines($normalized, $before, $after);
            $collapse =
                $isPropertyDocblock
                && $this->shouldCollapsePropertyDocblock($comment['text'], $mergedLines);
            $docblockText = $collapse
                ? '/** ' . ltrim($mergedLines[0]) . ' */'
                : $this->docblockNormalizer->render($mergedLines, $indent);

            $issue = Issue::new($message, $comments[$firstIndex]['trivia']->span)
                ->withHelp('Merge the comment into the adjacent docblock.')
                ->withEdit(TextEdit::replace($comment['trivia']->span, $docblockText));

            foreach ($standaloneIndices as $index) {
                $issue = $issue->withEdit($this->deleteStandaloneComment($source, $comments[$index]));
            }

            if ($group['trailing'] !== []) {
                $firstTrailing = $comments[$group['trailing'][0]];
                $lastTrailing  = $comments[$group['trailing'][count($group['trailing']) - 1]];
                $codeLineStart = $source->lineStart($firstTrailing['start']);
                $prefix        = substr($contents, $codeLineStart, $firstTrailing['start'] - $codeLineStart);
                $codeEnd       = $codeLineStart + strlen(rtrim($prefix, " \t"));
                $lineEnd       = $source->lineEnd($lastTrailing['end']);

                $issue = $issue->withEdit(TextEdit::delete(new Span($codeEnd, $lineEnd)));
            }

            $context->report($issue);
        }

        $this->lintRemainingComments($context, $source, $comments, $handled);
    }

    /**
     * @param list<array{trivia: Trivia, start: int, end: int, text: string, kind: TriviaKind}> $comments
     * @return array<int, true>
     */
    private function propertyDocblockStarts(LintContext $context, Source $source, array $comments): array
    {
        $starts = [];
        $nodes  = [
            ...$context->file->getNodes(NodeKind::PlainProperty),
            ...$context->file->getNodes(NodeKind::HookedProperty),
        ];

        foreach ($nodes as $node) {
            $low    = 0;
            $high   = count($comments) - 1;
            $latest = null;

            while ($low <= $high) {
                $middle = ($low + $high) >> 1;

                if ($comments[$middle]['end'] <= $node->span->start) {
                    $latest = $middle;
                    $low    = $middle + 1;
                    continue;
                }

                $high = $middle - 1;
            }

            if ($latest === null) {
                continue;
            }

            $comment = $comments[$latest];

            if ($comment['kind'] !== TriviaKind::DocBlockComment) {
                continue;
            }

            if (trim(substr($source->contents, $comment['end'], $node->span->start - $comment['end'])) !== '') {
                continue;
            }

            $starts[$comment['start']] = true;
        }

        return $starts;
    }

    /**
     * @param list<string> $lines
     */
    private function shouldCollapsePropertyDocblock(string $text, array $lines): bool
    {
        if (! str_contains($text, "\n") || count($lines) !== 1) {
            return false;
        }

        $line = ltrim($lines[0]);

        return $line !== '' && $line[0] === '@';
    }

    /**
     * @param list<array{trivia: Trivia, start: int, end: int, text: string, kind: TriviaKind}> $comments
     * @param array<int, true>                                                                    $commentStarts
     * @param array<int, true>                                                                    $handled
     * @return null|array{before: list<int>, after: list<int>, trailing: list<int>}
     */
    private function docblockGroup(
        Source $source,
        array $comments,
        array $commentStarts,
        int $docIndex,
        array $handled,
    ): ?array {
        $contents = $source->contents;
        $count    = count($comments);
        $before   = [];
        $anchor   = $comments[$docIndex]['start'];

        for ($index = $docIndex - 1; $index >= 0; $index--) {
            if (isset($handled[$index])) {
                break;
            }

            if ($comments[$index]['kind'] !== TriviaKind::SingleLineComment) {
                break;
            }

            if (! $source->isStandalone($comments[$index]['start'])) {
                break;
            }

            if (! $this->oneLineApart($contents, $comments[$index]['end'], $anchor)) {
                break;
            }

            $before[] = $index;
            $anchor   = $comments[$index]['start'];
        }

        $before = array_reverse($before);
        $after  = [];
        $anchor = $comments[$docIndex]['end'];

        for ($index = $docIndex + 1; $index < $count; $index++) {
            if (isset($handled[$index])) {
                break;
            }

            if ($comments[$index]['kind'] !== TriviaKind::SingleLineComment) {
                break;
            }

            if (! $source->isStandalone($comments[$index]['start'])) {
                break;
            }

            if (! $this->oneLineApart($contents, $anchor, $comments[$index]['start'])) {
                break;
            }

            $after[] = $index;
            $anchor  = $comments[$index]['end'];
        }

        $trailing   = [];
        $whitespace = strspn($contents, " \t\r\n", $anchor);
        $nextCode   = $anchor + $whitespace;
        $between    = substr($contents, $anchor, $whitespace);

        if ($nextCode < $source->length && substr_count($between, "\n") <= 1) {
            if (! isset($commentStarts[$nextCode])) {
                $codeLineStart = $source->lineStart($nextCode);
                $codeLineEnd   = $source->lineEnd($nextCode);

                for ($index = $docIndex + 1; $index < $count; $index++) {
                    if (isset($handled[$index])) {
                        continue;
                    }

                    if ($comments[$index]['start'] <= $nextCode) {
                        continue;
                    }

                    if ($comments[$index]['start'] >= $codeLineEnd) {
                        break;
                    }

                    if ($source->lineStart($comments[$index]['start']) === $codeLineStart) {
                        $trailing[] = $index;
                    }
                }
            }
        }

        if ($before === [] && $after === [] && $trailing === []) {
            return null;
        }

        return ['before' => $before, 'after' => $after, 'trailing' => $trailing];
    }

    /**
     * @param list<array{trivia: Trivia, start: int, end: int, text: string, kind: TriviaKind}> $comments
     * @param array<int, true>                                                                    $handled
     */
    private function lintRemainingComments(
        LintContext $context,
        Source $source,
        array $comments,
        array $handled,
    ): void {
        $contents   = $source->contents;
        $lineGroups = [];
        $multiline  = [];

        foreach ($comments as $index => $comment) {
            if (isset($handled[$index])) {
                continue;
            }

            if (str_contains($comment['text'], "\n")) {
                $multiline[] = $index;
                continue;
            }

            $lineGroups[$source->lineStart($comment['start'])][] = $index;
        }

        ksort($lineGroups);

        foreach ($lineGroups as $lineStart => $indices) {
            $lastEnd  = $comments[$indices[count($indices) - 1]]['end'];
            $lineEnd  = $source->lineEnd($lastEnd);
            $lineText = substr($contents, $lineStart, $lineEnd - $lineStart);
            $masked   = $lineText;

            foreach ($indices as $index) {
                $offset = $comments[$index]['start'] - $lineStart;
                $length = $comments[$index]['end'] - $comments[$index]['start'];

                if ($length <= 0) {
                    continue;
                }

                $masked = substr_replace($masked, str_repeat(' ', $length), $offset, $length);
            }

            $trimmed = rtrim($masked);

            if ($trimmed === '') {
                continue;
            }

            $lastCodePos = strlen($trimmed) - 1;
            $trailing    = [];

            foreach ($indices as $index) {
                if (($comments[$index]['start'] - $lineStart) > $lastCodePos) {
                    $trailing[] = $index;
                }
            }

            if ($trailing === []) {
                continue;
            }

            $issue = Issue::new(
                'Trailing comments are not allowed.',
                $comments[$trailing[0]]['trivia']->span,
            )->withHelp('Move the comment onto its own line above the code.');

            if (
                ! str_starts_with(ltrim($lineText), '<?')
                && ! $this->precededByDocblock($source, $comments, $lineStart)
            ) {
                $indent    = substr($lineText, 0, strspn($lineText, " \t"));
                $insertion = '';

                foreach ($trailing as $index) {
                    $insertion .= $indent . $comments[$index]['text'] . "\n";
                }

                $codeEnd = $lineStart + $lastCodePos + 1;

                $issue = $issue->withEdit(TextEdit::insert($lineStart, $insertion))
                    ->withEdit(TextEdit::delete(new Span($codeEnd, $lineEnd)));
            }

            $context->report($issue);
        }

        foreach ($multiline as $index) {
            $comment   = $comments[$index];
            $lineStart = $source->lineStart($comment['start']);
            $prefix    = substr($contents, $lineStart, $comment['start'] - $lineStart);

            if (trim($prefix) === '') {
                continue;
            }

            $lineEnd = $source->lineEnd($comment['end']);
            $after   = substr($contents, $comment['end'], $lineEnd - $comment['end']);

            if (trim($after) !== '') {
                continue;
            }

            $issue = Issue::new('Trailing comments are not allowed.', $comment['trivia']->span)
                ->withHelp('Move the comment onto its own line above the code.');
            $lineText = substr($contents, $lineStart, $lineEnd - $lineStart);

            if (
                ! str_starts_with(ltrim($lineText), '<?')
                && ! $this->precededByDocblock($source, $comments, $lineStart)
            ) {
                $indent  = substr($lineText, 0, strspn($lineText, " \t"));
                $codeEnd = $lineStart + strlen(rtrim($prefix, " \t"));

                $issue = $issue->withEdit(TextEdit::insert($lineStart, $indent . $comment['text'] . "\n"))
                    ->withEdit(TextEdit::delete(new Span($codeEnd, $lineEnd)));
            }

            $context->report($issue);
        }
    }

    private function oneLineApart(string $contents, int $end, int $start): bool
    {
        $between = substr($contents, $end, $start - $end);

        return trim($between) === '' && substr_count($between, "\n") === 1;
    }

    /**
     * @param list<array{trivia: Trivia, start: int, end: int, text: string, kind: TriviaKind}> $comments
     */
    private function precededByDocblock(Source $source, array $comments, int $lineStart): bool
    {
        $low    = 0;
        $high   = count($comments) - 1;
        $latest = null;

        while ($low <= $high) {
            $middle = ($low + $high) >> 1;

            if ($comments[$middle]['end'] <= $lineStart) {
                $latest = $middle;
                $low    = $middle + 1;
                continue;
            }

            $high = $middle - 1;
        }

        if ($latest === null) {
            return false;
        }

        $comment = $comments[$latest];

        if (! $source->isStandalone($comment['start'])) {
            return false;
        }

        if (trim(substr($source->contents, $comment['end'], $lineStart - $comment['end'])) !== '') {
            return false;
        }

        return $comment['kind'] === TriviaKind::DocBlockComment;
    }

    /**
     * @return list<string>
     */
    private function commentLines(string $text, TriviaKind $kind): array
    {
        if ($kind === TriviaKind::SingleLineComment) {
            return [trim(substr($text, 2))];
        }

        if ($kind === TriviaKind::HashComment) {
            return [trim(substr($text, 1))];
        }

        if ($kind === TriviaKind::DocBlockComment) {
            return $this->trimBlankLines($this->docblockNormalizer->contentLines($text));
        }

        return $this->normalizeCommentBody(substr($text, 2, -2));
    }

    /**
     * @param list<string> $existing
     * @param list<string> $before
     * @param list<string> $after
     * @return list<string>
     */
    private function buildMergedLines(array $existing, array $before, array $after): array
    {
        $existing = $this->trimBlankLines($existing);
        $lines    = [];

        if ($before !== []) {
            foreach ($before as $line) {
                $lines[] = $line;
            }

            if ($existing !== [] || $after !== []) {
                $lines[] = '';
            }
        }

        if ($existing !== []) {
            foreach ($existing as $line) {
                $lines[] = $line;
            }

            if ($after !== []) {
                $lines[] = '';
            }
        }

        foreach ($after as $line) {
            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * @param list<string> $lines
     * @return list<string>
     */
    private function trimBlankLines(array $lines): array
    {
        $start = 0;
        $end   = count($lines);

        while ($start < $end && trim($lines[$start]) === '') {
            $start++;
        }

        while ($end > $start && trim($lines[$end - 1]) === '') {
            $end--;
        }

        return array_slice($lines, $start, $end - $start);
    }

    /**
     * @return list<string>
     */
    private function normalizeCommentBody(string $body): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $body);

        if ($lines === false) {
            return [];
        }

        $result = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if (str_starts_with($line, '*')) {
                $line = substr($line, 1);

                if (str_starts_with($line, ' ')) {
                    $line = substr($line, 1);
                }
            }

            $result[] = rtrim($line);
        }

        $start = 0;
        $end   = count($result);

        while ($start < $end && $result[$start] === '') {
            $start++;
        }

        while ($end > $start && $result[$end - 1] === '') {
            $end--;
        }

        if ($start === 0 && $end === count($result)) {
            return $result;
        }

        return array_slice($result, $start, $end - $start);
    }

    /**
     * @param array{trivia: Trivia, start: int, end: int, text: string, kind: TriviaKind} $comment
     */
    private function deleteStandaloneComment(Source $source, array $comment): TextEdit
    {
        $contents  = $source->contents;
        $lineStart = $source->lineStart($comment['start']);
        $lineEnd   = $source->lineEnd($comment['end']);
        $prefix    = substr($contents, $lineStart, $comment['start'] - $lineStart);
        $suffix    = substr($contents, $comment['end'], $lineEnd - $comment['end']);

        if (trim($prefix) === '' && trim($suffix) === '') {
            $deleteEnd = $lineEnd < $source->length ? $lineEnd + 1 : $lineEnd;

            return TextEdit::delete(new Span($lineStart, $deleteEnd));
        }

        return TextEdit::delete($comment['trivia']->span);
    }
}
