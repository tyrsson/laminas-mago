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

use function ltrim;
use function rtrim;
use function str_starts_with;
use function strlen;
use function strpos;
use function strrpos;
use function strspn;
use function substr;
use function trim;

final class NoTrailingCommentsRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/no-trailing-comments',
            name: 'No trailing comments',
            description: 'Disallows comments after code on the same line.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    public function lint(LintContext $context): void
    {
        $contents = $context->file->contents;

        foreach ($context->file->getTrivia() as $trivia) {
            $start     = $trivia->span->start;
            $end       = $trivia->span->end;
            $lineStart = strrpos(substr($contents, 0, $start), "\n");
            $lineStart = $lineStart === false ? 0 : $lineStart + 1;
            $before    = substr($contents, $lineStart, $start - $lineStart);

            if (trim($before) === '') {
                continue;
            }

            $lineEnd = strpos($contents, "\n", $end);
            $lineEnd = $lineEnd === false ? strlen($contents) : $lineEnd;
            $after   = substr($contents, $end, $lineEnd - $end);

            if (trim($after) !== '') {
                continue;
            }

            $issue = Issue::new(
                'Trailing comments are not allowed.',
                $trivia->span,
            )->withHelp('Move the comment onto its own line above the code.');

            if (! str_starts_with(ltrim($before), '<?')) {
                $indent  = substr($before, 0, strspn($before, " \t"));
                $comment = substr($contents, $start, $end - $start);
                $codeEnd = $lineStart + strlen(rtrim($before, " \t"));

                $issue = $issue->withEdit(TextEdit::insert($lineStart, $indent . $comment . "\n"))
                    ->withEdit(TextEdit::delete(new Span($codeEnd, $lineEnd)));
            }

            $context->report($issue);
        }
    }
}
