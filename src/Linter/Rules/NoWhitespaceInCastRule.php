<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Syntax\NodeKind;

use function str_ends_with;
use function str_starts_with;
use function substr;
use function trim;

final class NoWhitespaceInCastRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/no-whitespace-in-cast',
            name: 'No whitespace in cast',
            description: 'Disallows whitespace inside cast parentheses.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::UnaryPrefixOperator],
        );
    }

    public function lint(LintContext $context): void
    {
        $text = $context->getText();

        if (! str_starts_with($text, '(') || ! str_ends_with($text, ')')) {
            return;
        }

        $normalized = '(' . trim(substr($text, 1, -1)) . ')';

        if ($text === $normalized) {
            return;
        }

        $context->report(
            Issue::new('Cast must not contain whitespace inside parentheses.', $context->node->span)
                ->withHelp('Use ' . $normalized . ' without internal whitespace.')
                ->withEdit(TextEdit::replace($context->node->span, $normalized)),
        );
    }
}
