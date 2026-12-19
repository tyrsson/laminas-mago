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

use function preg_match;

final class NoRedundantBreakContinueArgumentRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/no-redundant-break-continue-argument',
            name: 'No redundant break or continue argument',
            description: 'Disallows the redundant numeric argument 1 on break and continue.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Break, NodeKind::Continue],
        );
    }

    public function lint(LintContext $context): void
    {
        $text = $context->getText();

        if (preg_match('/^(break|continue)\s+1\s*;$/i', $text) !== 1) {
            return;
        }

        $keyword = $context->node->kind === NodeKind::Break ? 'break' : 'continue';

        $context->report(
            Issue::new('Omit the redundant numeric argument 1 from ' . $keyword . '.', $context->node->span)
                ->withHelp('Replace this with ' . $keyword . ';.')
                ->withEdit(TextEdit::replace($context->node->span, $keyword . ';')),
        );
    }
}
