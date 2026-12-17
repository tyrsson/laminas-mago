<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;

final class SingleConstantDeclarationRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/single-constant-declaration',
            name: 'Single constant declaration',
            description: 'Requires one class constant declaration per statement.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::ClassLikeConstant],
        );
    }

    public function lint(LintContext $context): void
    {
        $count = 0;

        foreach ($context->getChildren() as $child) {
            if ($child->kind === NodeKind::ClassLikeConstantItem) {
                $count += 1;
            }
        }

        if ($count < 2) {
            return;
        }

        $context->report(
            Issue::new('Only one constant may be declared per statement.', $context->node->span)
                ->withHelp('Split each constant into its own declaration.'),
        );
    }
}
