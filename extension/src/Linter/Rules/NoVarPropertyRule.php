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

use function strtolower;

final class NoVarPropertyRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/no-var-property',
            name: 'No var property',
            description: 'Disallows the var keyword for declaring properties.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::PlainProperty],
        );
    }

    public function lint(LintContext $context): void
    {
        foreach ($context->getChildren() as $child) {
            if ($child->kind !== NodeKind::Keyword) {
                continue;
            }

            if (strtolower($context->file->getText($child)) !== 'var') {
                continue;
            }

            $context->report(
                Issue::new('The var keyword must not be used to declare a property.', $child->span)
                    ->withHelp('Replace var with an explicit visibility modifier such as public.')
                    ->withEdit(TextEdit::replace($child->span, 'public')),
            );
        }
    }
}
