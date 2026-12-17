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

use function preg_match;
use function strpos;
use function strrpos;

final class ShortListSyntaxRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/short-list-syntax',
            name: 'Short list syntax',
            description: 'Requires short list syntax [...] instead of list(...).',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::List],
        );
    }

    public function lint(LintContext $context): void
    {
        $text = $context->getText();

        if (preg_match('/^list\s*\(/i', $text) !== 1) {
            return;
        }

        $openParenthesis  = strpos($text, '(');
        $closeParenthesis = strrpos($text, ')');

        if ($openParenthesis === false || $closeParenthesis === false) {
            return;
        }

        $start       = $context->node->span->start;
        $openingSpan = new Span($start, $start + $openParenthesis + 1);
        $closingSpan = new Span($start + $closeParenthesis, $start + $closeParenthesis + 1);

        $context->report(
            Issue::new('Use short list syntax [...] instead of list(...).', $context->node->span)
                ->withHelp('Replace list(...) with [...].')
                ->withEdit(TextEdit::replace($openingSpan, '['))
                ->withEdit(TextEdit::replace($closingSpan, ']')),
        );
    }
}
