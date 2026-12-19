<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;

use function sprintf;
use function strtolower;

final class NoLogicalAndOrRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/no-logical-and-or',
            name: 'No logical and or',
            description: 'Disallows the alternative logical operators and and or.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::BinaryOperator],
        );
    }

    public function lint(LintContext $context): void
    {
        $operator    = strtolower($context->getText());
        $replacement = match ($operator) {
            'and'   => '&&',
            'or'    => '||',
            default => null,
        };

        if ($replacement === null) {
            return;
        }

        $context->report(
            Issue::new(
                sprintf('Logical operator "%s" is prohibited; use "%s" instead', $operator, $replacement),
                $context->node->span,
            )->withHelp('Replace ' . $operator . ' with ' . $replacement . '.'),
        );
    }
}
