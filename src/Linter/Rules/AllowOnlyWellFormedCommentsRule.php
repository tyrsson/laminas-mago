<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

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

use function array_pop;
use function array_reverse;
use function array_shift;
use function count;
use function ksort;
use function ltrim;
use function preg_split;
use function rtrim;
use function str_contains;
use function str_repeat;
use function str_starts_with;
use function strlen;
use function strpos;
use function strrpos;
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
        $contents = $context->file->contents;
        $comments = [];

        foreach ($context->file->getTrivia() as $trivia) {
            $comments[] = [
                'trivia' => $trivia,
                'start'  => $trivia->span->start,
                'end'    => $trivia->span->end,
                'text'   => substr($contents, $trivia->span->start, $trivia->span->length()),
                'kind'   => $trivia->kind,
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

            $lineStart = $this->lineStart($contents, $comment['start']);
            $prefix    = substr($contents, $lineStart, $comment['start'] - $lineStart);

            if (trim($prefix) !== '') {
                continue;
            }

            $group = $this->docblockGroup($contents, $comments, $docIndex, $handled);

            if ($group === null) {
                continue;
            }

            $handled[$docIndex] = true;
            foreach ([...$group['before'], ...$group['after'], ...$group['trailing']] as $index) {
                $handled[$index] = true;
            }

            $indent = $this->indentationAt($contents, $comment['start']);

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
                $issue = $issue->withEdit($this->deleteStandaloneComment($contents, $comments[$index]));
            }

            if ($group['trailing'] !== []) {
                $firstTrailing = $comments[$group['trailing'][0]];
                $lastTrailing  = $comments[$group['trailing'][count($group['trailing']) - 1]];
                $codeLineStart = $this->lineStart($contents, $firstTrailing['start']);
                $prefix        = substr($contents, $codeLineStart, $firstTrailing['start'] - $codeLineStart);
                $codeEnd       = $codeLineStart + strlen(rtrim($prefix, " \t"));
                $lineEnd       = $this->lineEnd($contents, $lastTrailing['end']);

                $issue = $issue->withEdit(TextEdit::delete(new Span($codeEnd, $lineEnd)));
            }

            $context->report($issue);
        }

        $this->lintRemainingComments($context, $comments, $handled);
    }

    /**
     * @param list<array{trivia: Trivia, start: int, end: int, text: string, kind: TriviaKind}> $comments
     * @param array<int, true>                                                                    $handled
     *
     * @return null|array{before: list<int>, after: list<int>, trailing: list<int>}
     */
    private function docblockGroup(string $contents, array $comments, int $docIndex, array $handled): ?array
    {
        $count  = count($comments);
        $before = [];
        $anchor = $comments[$docIndex]['start'];

        for ($index = $docIndex - 1; $index >= 0; $index--) {
            if (isset($handled[$index])) {
                break;
            }

            if ($comments[$index]['kind'] !== TriviaKind::SingleLineComment) {
                break;
            }

            if (! $this->isStandaloneComment($contents, $comments[$index]['start'])) {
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

            if (! $this->isStandaloneComment($contents, $comments[$index]['start'])) {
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

        if ($nextCode < strlen($contents) && substr_count($between, "\n") <= 1) {
            $commentStartsHere = false;

            foreach ($comments as $comment) {
                if ($comment['start'] === $nextCode) {
                    $commentStartsHere = true;
                    break;
                }
            }

            if (! $commentStartsHere) {
                $codeLineStart = $this->lineStart($contents, $nextCode);
                $codeLineEnd   = $this->lineEnd($contents, $nextCode);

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

                    if ($this->lineStart($contents, $comments[$index]['start']) === $codeLineStart) {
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
    private function lintRemainingComments(LintContext $context, array $comments, array $handled): void
    {
        $contents   = $context->file->contents;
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

            $lineGroups[$this->lineStart($contents, $comment['start'])][] = $index;
        }

        ksort($lineGroups);

        foreach ($lineGroups as $lineStart => $indices) {
            $lastEnd  = $comments[$indices[count($indices) - 1]]['end'];
            $lineEnd  = $this->lineEnd($contents, $lastEnd);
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
                && ! $this->precededByDocblock($contents, $comments, $lineStart)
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
            $lineStart = $this->lineStart($contents, $comment['start']);
            $prefix    = substr($contents, $lineStart, $comment['start'] - $lineStart);

            if (trim($prefix) === '') {
                continue;
            }

            $lineEnd = $this->lineEnd($contents, $comment['end']);
            $after   = substr($contents, $comment['end'], $lineEnd - $comment['end']);

            if (trim($after) !== '') {
                continue;
            }

            $issue = Issue::new('Trailing comments are not allowed.', $comment['trivia']->span)
                ->withHelp('Move the comment onto its own line above the code.');
            $lineText = substr($contents, $lineStart, $lineEnd - $lineStart);

            if (
                ! str_starts_with(ltrim($lineText), '<?')
                && ! $this->precededByDocblock($contents, $comments, $lineStart)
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

    private function isStandaloneComment(string $contents, int $offset): bool
    {
        $lineStart = $this->lineStart($contents, $offset);

        return trim(substr($contents, $lineStart, $offset - $lineStart)) === '';
    }

    /**
     * @param list<array{trivia: Trivia, start: int, end: int, text: string, kind: TriviaKind}> $comments
     */
    private function precededByDocblock(string $contents, array $comments, int $lineStart): bool
    {
        $preceding = null;

        foreach ($comments as $comment) {
            if ($comment['end'] > $lineStart) {
                continue;
            }

            if (! $this->isStandaloneComment($contents, $comment['start'])) {
                continue;
            }

            if (trim(substr($contents, $comment['end'], $lineStart - $comment['end'])) !== '') {
                continue;
            }

            if ($preceding === null || $comment['end'] > $preceding['end']) {
                $preceding = $comment;
            }
        }

        return $preceding !== null && $preceding['kind'] === TriviaKind::DocBlockComment;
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

        while ($result !== [] && $result[0] === '') {
            array_shift($result);
        }

        while ($result !== [] && $result[count($result) - 1] === '') {
            array_pop($result);
        }

        return $result;
    }

    /**
     * @param array{trivia: Trivia, start: int, end: int, text: string, kind: TriviaKind} $comment
     */
    private function deleteStandaloneComment(string $contents, array $comment): TextEdit
    {
        $lineStart = $this->lineStart($contents, $comment['start']);
        $lineEnd   = $this->lineEnd($contents, $comment['end']);
        $prefix    = substr($contents, $lineStart, $comment['start'] - $lineStart);
        $suffix    = substr($contents, $comment['end'], $lineEnd - $comment['end']);

        if (trim($prefix) === '' && trim($suffix) === '') {
            $deleteEnd = $lineEnd < strlen($contents) ? $lineEnd + 1 : $lineEnd;

            return TextEdit::delete(new Span($lineStart, $deleteEnd));
        }

        return TextEdit::delete($comment['trivia']->span);
    }

    private function lineStart(string $contents, int $offset): int
    {
        $newline = strrpos(substr($contents, 0, $offset), "\n");

        return $newline === false ? 0 : $newline + 1;
    }

    private function lineEnd(string $contents, int $offset): int
    {
        $newline = strpos($contents, "\n", $offset);

        return $newline === false ? strlen($contents) : $newline;
    }

    private function indentationAt(string $contents, int $offset): string
    {
        $lineStart = $this->lineStart($contents, $offset);
        $prefix    = substr($contents, $lineStart, $offset - $lineStart);

        return substr($prefix, 0, strspn($prefix, " \t"));
    }
}
