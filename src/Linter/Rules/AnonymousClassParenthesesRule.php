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
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;

final class AnonymousClassParenthesesRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/anonymous-class-parentheses',
            name: 'Anonymous class parentheses',
            description: 'Requires anonymous classes with no arguments to omit the empty parentheses.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    public function lint(LintContext $context): void
    {
        $file = $context->file;

        foreach ($file->getNodes(NodeKind::AnonymousClass) as $anonymousClass) {
            $argumentList = $this->argumentList($file, $anonymousClass);

            if ($argumentList === null || $file->getChildren($argumentList) !== []) {
                continue;
            }

            $span  = $argumentList->span;
            $edit  = $this->removeParentheses($file, $span->start, $span->end);
            $issue = Issue::new(
                'Anonymous classes with no arguments must omit the empty parentheses.',
                $span,
            )->withHelp('Remove the empty parentheses after class.');

            if ($edit !== null) {
                $issue = $issue->withEdit($edit);
            }

            $context->report($issue);
        }
    }

    private function argumentList(SourceFile $file, Node $anonymousClass): Node|null
    {
        foreach ($file->getChildren($anonymousClass) as $child) {
            if ($child->kind === NodeKind::PartialArgumentList) {
                return $child;
            }
        }

        return null;
    }

    private function removeParentheses(SourceFile $file, int $start, int $end): TextEdit|null
    {
        foreach ($file->getTrivia() as $trivia) {
            if ($trivia->span->start >= $start && $trivia->span->end <= $end) {
                return null;
            }
        }

        $contents = $file->contents;

        while ($start > 0) {
            $before = $contents[$start - 1];

            if ($before !== ' ' && $before !== "\t") {
                break;
            }

            $start--;
        }

        $after       = $contents[$end] ?? '';
        $replacement = $after === ' ' || $after === "\t" || $after === "\n" || $after === "\r" ? '' : ' ';

        return TextEdit::replace(new Span($start, $end), $replacement);
    }
}
