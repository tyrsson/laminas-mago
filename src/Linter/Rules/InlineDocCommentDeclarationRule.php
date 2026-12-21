<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Laminas\MagoExtension\Linter\DocblockLines;
use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\TriviaKind;

use function count;
use function ltrim;
use function preg_match;
use function preg_match_all;
use function preg_quote;
use function preg_split;
use function rtrim;
use function str_contains;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function strpos;
use function strspn;
use function substr;
use function substr_count;
use function trim;

use const PREG_OFFSET_CAPTURE;

/**
 * Validates inline PHPDoc @var declarations.
 *
 * @type Annotation = array{payload: string, payloadStart: int, payloadEnd: int, start: int, multiline: bool}
 * @type PayloadAnalysis = array{valid: bool, variable: null|string, type: null|string, fixable: bool}
 */
final class InlineDocCommentDeclarationRule implements Rule
{
    private const string RESULT_VALID         = 'valid';
    private const string RESULT_MISSING       = 'missing';
    private const string RESULT_NO_ASSIGNMENT = 'no-assignment';

    private readonly DocblockLines $docblockLines;

    public function __construct()
    {
        $this->docblockLines = new DocblockLines();
    }

    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/inline-doc-comment-declaration',
            name: 'Inline doc comment declaration',
            description: 'Validates inline PHPDoc @var declarations, their comment syntax, and their variable association.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    public function lint(LintContext $context): void
    {
        $file           = $context->file;
        $contents       = $file->contents;
        $lines          = preg_split('/\r\n|\r|\n/', $contents);
        $attributeLists = $file->getNodes(NodeKind::AttributeList);
        $propertyNodes  = [...$file->getNodes(NodeKind::PlainProperty), ...$file->getNodes(NodeKind::HookedProperty)];

        if ($lines === false) {
            return;
        }

        foreach ($file->getTrivia() as $trivia) {
            $text = substr($contents, $trivia->span->start, $trivia->span->length());

            if ($trivia->kind === TriviaKind::MultiLineComment) {
                if (preg_match('~^/\*\s*@var\s+~', $text) === 1) {
                    $this->reportInlineCommentType($context, $trivia->span->start, $trivia->span->end, $text);
                }

                continue;
            }

            if ($trivia->kind !== TriviaKind::DocBlockComment) {
                continue;
            }

            if ($this->isDeclarationDocblock($contents, $trivia->span->end, $attributeLists, $propertyNodes)) {
                continue;
            }

            $annotations = $this->annotations($text, $trivia->span->start);

            if ($annotations === []) {
                continue;
            }

            $startLine = substr_count(substr($contents, 0, $trivia->span->start), "\n");
            $endLine   = substr_count(substr($contents, 0, $trivia->span->end - 1), "\n");
            $previous  = $this->previousCodeLine($lines, $startLine);
            $next      = $this->nextCodeLine($lines, $endLine);

            foreach ($annotations as $annotation) {
                $analysis = $this->analyzePayload($annotation['payload']);

                if (! $analysis['valid']) {
                    $this->reportInvalidFormat($context, $annotation, $analysis);
                    continue;
                }

                if ($analysis['variable'] === null) {
                    continue;
                }

                $this->checkVariable($context, $trivia->span->start, $analysis['variable'], $previous, $next);
            }
        }
    }

    /**
     * @param list<Node> $attributeLists
     * @param list<Node> $properties
     */
    private function isDeclarationDocblock(
        string $contents,
        int $afterOffset,
        array $attributeLists,
        array $properties,
    ): bool {
        $position = $this->skipWhitespace($contents, $afterOffset);

        while (true) {
            $matched = false;

            foreach ($attributeLists as $attributeList) {
                if ($attributeList->span->start !== $position) {
                    continue;
                }

                $position = $this->skipWhitespace($contents, $attributeList->span->end);
                $matched  = true;
                break;
            }

            if (! $matched) {
                break;
            }
        }

        $rest = substr($contents, $position);

        if (preg_match('/^(?:private|protected|public|readonly|final|const)\b/', $rest) === 1) {
            return true;
        }

        if (preg_match('/^static\b/', $rest) !== 1) {
            return false;
        }

        $afterStatic = $this->skipWhitespace($contents, $position + 6);
        $restAfter   = substr($contents, $afterStatic);

        if (preg_match('/^(?:private|protected|public|readonly)\b/', $restAfter) === 1) {
            return true;
        }

        if (($contents[$afterStatic] ?? '') !== '$') {
            return false;
        }

        foreach ($properties as $property) {
            if ($property->span->start <= $afterStatic && $property->span->end > $afterStatic) {
                return true;
            }
        }

        return false;
    }

    private function skipWhitespace(string $contents, int $offset): int
    {
        $length = strlen($contents);

        while ($offset < $length) {
            $character = $contents[$offset];

            if ($character !== ' ' && $character !== "\t" && $character !== "\n" && $character !== "\r") {
                break;
            }

            $offset++;
        }

        return $offset;
    }

    /**
     * @return list<Annotation>
     */
    private function annotations(string $docblock, int $base): array
    {
        /** @var list<Annotation> $annotations */
        $annotations         = [];
        $currentPayload      = null;
        $currentPayloadStart = 0;
        $currentPayloadEnd   = 0;
        $currentStart        = 0;
        $currentMultiline    = false;

        foreach ($this->docblockLines->parse($docblock, $base) as $line) {
            $content = $line['content'];
            $trimmed = trim($content);

            if ($trimmed !== '' && str_starts_with($trimmed, '@')) {
                if ($currentPayload !== null) {
                    $annotations[] = [
                        'payload'      => $currentPayload,
                        'payloadStart' => $currentPayloadStart,
                        'payloadEnd'   => $currentPayloadEnd,
                        'start'        => $currentStart,
                        'multiline'    => $currentMultiline,
                    ];
                }

                $currentPayload = null;

                if (preg_match('/^@var(?:\s|$)/', $trimmed) === 1) {
                    $atPosition = strpos($content, '@');

                    if ($atPosition === false) {
                        continue;
                    }

                    $afterTag            = substr($content, $atPosition + 4);
                    $leading             = strspn($afterTag, " \t");
                    $currentPayload      = rtrim(substr($afterTag, $leading));
                    $currentPayloadStart = $line['contentStart'] + $atPosition + 4 + $leading;
                    $currentPayloadEnd   = $line['contentStart'] + strlen($content);
                    $currentStart        = $line['contentStart'] + $atPosition;
                    $currentMultiline    = false;
                }

                continue;
            }

            if ($currentPayload !== null) {
                $currentPayload    .= "\n" . $content;
                $currentPayloadEnd = $line['contentStart'] + strlen($content);
                $currentMultiline  = true;
            }
        }

        if ($currentPayload !== null) {
            $annotations[] = [
                'payload'      => $currentPayload,
                'payloadStart' => $currentPayloadStart,
                'payloadEnd'   => $currentPayloadEnd,
                'start'        => $currentStart,
                'multiline'    => $currentMultiline,
            ];
        }

        return $annotations;
    }

    /**
     * @return PayloadAnalysis
     */
    private function analyzePayload(string $payload): array
    {
        $payload = trim($payload);

        if ($payload === '') {
            return ['valid' => false, 'variable' => null, 'type' => null, 'fixable' => false];
        }

        $matches = [];

        if (preg_match_all('/\$[A-Za-z_][A-Za-z0-9_]*/', $payload, $matches, PREG_OFFSET_CAPTURE) < 1) {
            return ['valid' => false, 'variable' => null, 'type' => null, 'fixable' => false];
        }

        $last     = $matches[0][count($matches[0]) - 1];
        $variable = $last[0];
        $offset   = (int) $last[1];
        $before   = trim(substr($payload, 0, $offset));

        if ($before !== '') {
            return ['valid' => true, 'variable' => $variable, 'type' => $before, 'fixable' => false];
        }

        $rest    = trim(substr($payload, strlen($variable)));
        $fixable = $rest !== '' && preg_match('/\s/', $rest) !== 1;

        return [
            'valid'    => false,
            'variable' => $variable,
            'type'     => $fixable ? $rest : null,
            'fixable'  => $fixable,
        ];
    }

    /**
     * @param Annotation    $annotation
     * @param PayloadAnalysis $analysis
     */
    private function reportInvalidFormat(LintContext $context, array $annotation, array $analysis): void
    {
        $payload      = trim($annotation['payload']);
        $display      = $payload === '' ? '@var' : '@var ' . $payload;
        $variableName = $analysis['variable'] ?? '$variableName';
        $span         = new Span($annotation['start'], $annotation['start'] + 4);

        if ($analysis['fixable'] && $analysis['type'] !== null && $analysis['variable'] !== null) {
            $type  = $analysis['type'];
            $issue = Issue::new(
                'Invalid inline documentation comment format "'
                    . $display
                    . '", expected "@var '
                    . $type
                    . ' '
                    . $analysis['variable']
                    . '".',
                $span,
            )->withHelp('Use "@var type $variableName Optional description" for inline documentation comments.');

            if (! $annotation['multiline']) {
                $issue = $issue->withEdit(
                    TextEdit::replace(
                        new Span($annotation['payloadStart'], $annotation['payloadEnd']),
                        $type . ' ' . $analysis['variable'],
                    ),
                );
            }

            $context->report($issue);

            return;
        }

        $context->report(
            Issue::new(
                'Invalid inline documentation comment format "'
                    . $display
                    . '", expected "@var type '
                    . $variableName
                    . ' Optional description".',
                $span,
            )->withHelp('Use "@var type $variableName Optional description" for inline documentation comments.'),
        );
    }

    private function reportInlineCommentType(LintContext $context, int $start, int $end, string $text): void
    {
        $fixed = '/**' . substr($text, 2);

        if (! str_contains($text, "\n")) {
            $inner = trim(substr($text, 2, -2));

            if (str_starts_with($inner, '@var')) {
                $payload  = ltrim(substr($inner, 4));
                $analysis = $this->analyzePayload($payload);

                if (
                    $analysis['fixable']
                    && $analysis['type'] !== null
                    && $analysis['variable'] !== null
                ) {
                    $fixed = '/** @var ' . $analysis['type'] . ' ' . $analysis['variable'] . ' */';
                }
            }
        }

        $context->report(
            Issue::new(
                'Invalid comment type /* */ for inline documentation comment, use /** */.',
                new Span($start, $end),
            )->withHelp('Use /** */ for inline documentation comments.')
                ->withEdit(TextEdit::replace(new Span($start, $end), $fixed)),
        );
    }

    private function checkVariable(
        LintContext $context,
        int $commentStart,
        string $variable,
        string|null $previous,
        string|null $next,
    ): void {
        $previousResult = $previous === null ? self::RESULT_MISSING : $this->lineResult($previous, $variable);

        if ($previousResult === self::RESULT_VALID) {
            return;
        }

        $nextResult = $next === null ? self::RESULT_MISSING : $this->lineResult($next, $variable);

        if ($nextResult === self::RESULT_VALID) {
            return;
        }

        $span = new Span($commentStart, $commentStart + 3);

        if ($nextResult === self::RESULT_NO_ASSIGNMENT) {
            $context->report(
                Issue::new(
                    'No assignment to ' . $variable . ' variable before or after the documentation comment.',
                    $span,
                ),
            );

            return;
        }

        $context->report(
            Issue::new(
                'Missing variable ' . $variable . ' before or after the documentation comment.',
                $span,
            ),
        );
    }

    private function lineResult(string $line, string $variable): string
    {
        $line          = ltrim($line);
        $matches       = [];
        $asMatches     = [];
        $variableMatch = [];

        if (preg_match('/^foreach\s*\((.*)\)/s', $line, $matches) === 1) {
            if (preg_match('/\bas\b(.*)$/s', $matches[1], $asMatches) !== 1) {
                return self::RESULT_MISSING;
            }

            return $this->containsVariable($asMatches[1], $variable) ? self::RESULT_VALID : self::RESULT_MISSING;
        }

        if (preg_match('/^while\s*\((.*)\)/s', $line, $matches) === 1) {
            $pattern = '/(?<![A-Za-z0-9_])' . preg_quote($variable, '/') . '(?![A-Za-z0-9_])/';

            if (preg_match($pattern, $matches[1], $variableMatch, PREG_OFFSET_CAPTURE) !== 1) {
                return self::RESULT_MISSING;
            }

            $after = ltrim(substr($matches[1], (int) $variableMatch[0][1] + strlen($variable)));

            return preg_match('/^=(?![=>])/', $after) === 1 ? self::RESULT_VALID : self::RESULT_NO_ASSIGNMENT;
        }

        if (preg_match('/^list\s*\(([^)]*)\)/i', $line, $matches) === 1) {
            return $this->containsVariable($matches[1], $variable) ? self::RESULT_VALID : self::RESULT_MISSING;
        }

        if (str_starts_with($line, '[')) {
            return $this->shortArrayResult($line, $variable);
        }

        if (preg_match('/^(?:static\s+)?(?:function|fn)\b/', $line) === 1) {
            return $this->closureHasVariable($line, $variable) ? self::RESULT_VALID : self::RESULT_MISSING;
        }

        if (preg_match('/^static\s+(\$[A-Za-z_][A-Za-z0-9_]*)(.*)$/s', $line, $matches) === 1) {
            $rest       = ltrim($matches[2]);
            $assignment = str_starts_with($rest, ';') || preg_match('/^(?:\?\?=|=)(?![=>])/', $rest) === 1;

            if (! $assignment) {
                return self::RESULT_NO_ASSIGNMENT;
            }

            if ($matches[1] === $variable) {
                return self::RESULT_VALID;
            }

            return $this->closureHasVariable($line, $variable) ? self::RESULT_VALID : self::RESULT_MISSING;
        }

        if (preg_match('/^(\$[A-Za-z_][A-Za-z0-9_]*)(.*)$/s', $line, $matches) === 1) {
            $first = $matches[1];

            if ($first === '$this') {
                if ($variable === '$this') {
                    return self::RESULT_VALID;
                }

                return $this->closureHasVariable($line, $variable) ? self::RESULT_VALID : self::RESULT_MISSING;
            }

            $rest       = ltrim($matches[2]);
            $assignment = preg_match('/^(?:\?\?=|=)(?![=>])/', $rest) === 1;

            if (! $assignment) {
                return $this->closureHasVariable($line, $variable)
                    ? self::RESULT_VALID
                    : self::RESULT_NO_ASSIGNMENT;
            }

            if ($first === $variable) {
                return self::RESULT_VALID;
            }

            return $this->closureHasVariable($line, $variable) ? self::RESULT_VALID : self::RESULT_MISSING;
        }

        return $this->closureHasVariable($line, $variable) ? self::RESULT_VALID : self::RESULT_MISSING;
    }

    private function shortArrayResult(string $line, string $variable): string
    {
        $depth  = 0;
        $length = strlen($line);
        $close  = null;

        for ($index = 0; $index < $length; $index++) {
            $character = $line[$index];

            if ($character === '[') {
                $depth++;
                continue;
            }

            if ($character !== ']') {
                continue;
            }

            $depth--;

            if ($depth === 0) {
                $close = $index;
                break;
            }
        }

        if ($close === null) {
            return self::RESULT_MISSING;
        }

        $inside = substr($line, 1, $close - 1);
        $after  = ltrim(substr($line, $close + 1));

        if (preg_match('/^(?:\?\?=|=)(?![=>])/', $after) !== 1) {
            return self::RESULT_NO_ASSIGNMENT;
        }

        return $this->containsVariable($inside, $variable) ? self::RESULT_VALID : self::RESULT_MISSING;
    }

    private function closureHasVariable(string $line, string $variable): bool
    {
        $matches = [];

        if (preg_match_all('/\b(?:function|fn)\s*&?\s*\(([^)]*)\)/i', $line, $matches) < 1) {
            return false;
        }

        foreach ($matches[1] as $parameters) {
            if ($this->containsVariable($parameters, $variable)) {
                return true;
            }
        }

        return false;
    }

    private function containsVariable(string $text, string $variable): bool
    {
        return preg_match('/(?<![A-Za-z0-9_])' . preg_quote($variable, '/') . '(?![A-Za-z0-9_])/', $text) === 1;
    }

    /**
     * @param list<string> $lines
     */
    private function previousCodeLine(array $lines, int $line): string|null
    {
        $index = $line - 1;

        while ($index >= 0) {
            $text = trim($lines[$index]);

            if ($text === '') {
                return null;
            }

            if (str_ends_with($text, '*/')) {
                while ($index >= 0 && ! str_contains($lines[$index], '/*')) {
                    $index--;
                }

                $index--;
                continue;
            }

            if (str_starts_with($text, '//') || str_starts_with($text, '#')) {
                $index--;
                continue;
            }

            return $text;
        }

        return null;
    }

    /**
     * @param list<string> $lines
     */
    private function nextCodeLine(array $lines, int $line): string|null
    {
        $index = $line + 1;
        $count = count($lines);

        while ($index < $count) {
            $text = trim($lines[$index]);

            if ($text === '') {
                return null;
            }

            if (str_starts_with($text, '/*')) {
                while ($index < $count && ! str_contains($lines[$index], '*/')) {
                    $index++;
                }

                $index++;
                continue;
            }

            if (str_starts_with($text, '//') || str_starts_with($text, '#')) {
                $index++;
                continue;
            }

            return $text;
        }

        return null;
    }
}
