<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Laminas\MagoExtension\Linter\Support\SourceLayout;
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

final class AllowOnlyWellFormedCommentsRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/allow-only-well-formed-comments',
            name: 'Allow only well formed comments',
            description: 'Disallows trailing comments and merges standalone line comments into adjacent docblocks.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    public function lint(LintContext $context): void
    {
        $trivia = $context->file->getTrivia();

        if ($trivia === []) {
            return;
        }

        $layout        = new SourceLayout($context->file->contents);
        $contents      = $layout->contents;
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

        $handled = [];

        foreach ($comments as $docIndex => $comment) {
            if (isset($handled[$docIndex])) {
                continue;
            }

            if ($comment['kind'] !== TriviaKind::DocBlockComment) {
                continue;
            }

            $lineStart = $layout->lineStart($comment['start']);
            $prefix    = substr($contents, $lineStart, $comment['start'] - $lineStart);

            if (trim($prefix) !== '') {
                continue;
            }

            $group = $this->docblockGroup($layout, $comments, $commentStarts, $docIndex, $handled);

            if ($group === null) {
                continue;
            }

            $handled[$docIndex] = true;
            foreach ([...$group['before'], ...$group['after'], ...$group['trailing']] as $index) {
                $handled[$index] = true;
            }

            $indent = $layout->indentationAt($comment['start']);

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

            $issue = Issue::new($message, $comments[$firstIndex]['trivia']->span)
                ->withHelp('Merge the comment into the adjacent docblock.')
                ->withEdit(TextEdit::replace(
                    $comment['trivia']->span,
                    $this->mergeIntoDocblock($comment['text'], $indent, $before, $after),
                ));

            foreach ($standaloneIndices as $index) {
                $issue = $issue->withEdit($this->deleteStandaloneComment($layout, $comments[$index]));
            }

            if ($group['trailing'] !== []) {
                $firstTrailing = $comments[$group['trailing'][0]];
                $lastTrailing  = $comments[$group['trailing'][count($group['trailing']) - 1]];
                $codeLineStart = $layout->lineStart($firstTrailing['start']);
                $prefix        = substr($contents, $codeLineStart, $firstTrailing['start'] - $codeLineStart);
                $codeEnd       = $codeLineStart + strlen(rtrim($prefix, " \t"));
                $lineEnd       = $layout->lineEnd($lastTrailing['end']);

                $issue = $issue->withEdit(TextEdit::delete(new Span($codeEnd, $lineEnd)));
            }

            $context->report($issue);
        }

        $this->lintRemainingComments($context, $layout, $comments, $handled);
    }

    /**
     * @param list<array{trivia: Trivia, start: int, end: int, text: string, kind: TriviaKind}> $comments
     * @param array<int, true>                                                                    $commentStarts
     * @param array<int, true>                                                                    $handled
     *
     * @return null|array{before: list<int>, after: list<int>, trailing: list<int>}
     */
    private function docblockGroup(
        SourceLayout $layout,
        array $comments,
        array $commentStarts,
        int $docIndex,
        array $handled,
    ): ?array {
        $contents = $layout->contents;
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

            if (! $layout->isStandalone($comments[$index]['start'])) {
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

            if (! $layout->isStandalone($comments[$index]['start'])) {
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

        if ($nextCode < $layout->length && substr_count($between, "\n") <= 1) {
            if (! isset($commentStarts[$nextCode])) {
                $codeLineStart = $layout->lineStart($nextCode);
                $codeLineEnd   = $layout->lineEnd($nextCode);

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

                    if ($layout->lineStart($comments[$index]['start']) === $codeLineStart) {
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
        SourceLayout $layout,
        array $comments,
        array $handled,
    ): void {
        $contents   = $layout->contents;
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

            $lineGroups[$layout->lineStart($comment['start'])][] = $index;
        }

        ksort($lineGroups);

        foreach ($lineGroups as $lineStart => $indices) {
            $lastEnd  = $comments[$indices[count($indices) - 1]]['end'];
            $lineEnd  = $layout->lineEnd($lastEnd);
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
                && ! $this->precededByDocblock($layout, $comments, $lineStart)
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
            $lineStart = $layout->lineStart($comment['start']);
            $prefix    = substr($contents, $lineStart, $comment['start'] - $lineStart);

            if (trim($prefix) === '') {
                continue;
            }

            $lineEnd = $layout->lineEnd($comment['end']);
            $after   = substr($contents, $comment['end'], $lineEnd - $comment['end']);

            if (trim($after) !== '') {
                continue;
            }

            $issue = Issue::new('Trailing comments are not allowed.', $comment['trivia']->span)
                ->withHelp('Move the comment onto its own line above the code.');
            $lineText = substr($contents, $lineStart, $lineEnd - $lineStart);

            if (
                ! str_starts_with(ltrim($lineText), '<?')
                && ! $this->precededByDocblock($layout, $comments, $lineStart)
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
    private function precededByDocblock(SourceLayout $layout, array $comments, int $lineStart): bool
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

        if (! $layout->isStandalone($comment['start'])) {
            return false;
        }

        if (trim(substr($layout->contents, $comment['end'], $lineStart - $comment['end'])) !== '') {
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
            return $this->docblockLines($text);
        }

        return $this->normalizeCommentBody(substr($text, 2, -2));
    }

    /**
     * @param list<string> $before
     * @param list<string> $after
     */
    private function mergeIntoDocblock(string $docblock, string $indent, array $before, array $after): string
    {
        $existing = $this->docblockLines($docblock);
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

        $output = "/**\n";

        foreach ($lines as $line) {
            $output .= $indent . ($line === '' ? ' *' : ' * ' . $line) . "\n";
        }

        return $output . $indent . ' */';
    }

    /**
     * @return list<string>
     */
    private function docblockLines(string $docblock): array
    {
        return $this->normalizeCommentBody(substr($docblock, 3, -2));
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
    private function deleteStandaloneComment(SourceLayout $layout, array $comment): TextEdit
    {
        $contents  = $layout->contents;
        $lineStart = $layout->lineStart($comment['start']);
        $lineEnd   = $layout->lineEnd($comment['end']);
        $prefix    = substr($contents, $lineStart, $comment['start'] - $lineStart);
        $suffix    = substr($contents, $comment['end'], $lineEnd - $comment['end']);

        if (trim($prefix) === '' && trim($suffix) === '') {
            $deleteEnd = $lineEnd < $layout->length ? $lineEnd + 1 : $lineEnd;

            return TextEdit::delete(new Span($lineStart, $deleteEnd));
        }

        return TextEdit::delete($comment['trivia']->span);
    }
}
