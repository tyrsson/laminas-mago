<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;

use function strtolower;

final class MemberVisibilityRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/member-visibility',
            name: 'Member visibility',
            description: 'Requires explicit visibility on properties, class constants, and methods.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::ClassLikeConstant, NodeKind::PlainProperty, NodeKind::Method],
        );
    }

    public function lint(LintContext $context): void
    {
        foreach ($context->getChildren() as $child) {
            if ($child->kind !== NodeKind::Modifier) {
                continue;
            }

            $modifier = strtolower($context->file->getText($child));

            if ($modifier === 'public' || $modifier === 'protected' || $modifier === 'private') {
                return;
            }
        }

        $message = match ($context->node->kind) {
            NodeKind::ClassLikeConstant => 'Class constant must declare visibility explicitly.',
            NodeKind::PlainProperty     => 'Property must declare visibility explicitly.',
            NodeKind::Method            => 'Method must declare visibility explicitly.',
            default                     => 'Member must declare visibility explicitly.',
        };

        $context->report(
            Issue::new($message, $context->node->span)
                ->withHelp('Add a public, protected, or private visibility modifier.'),
        );
    }
}
