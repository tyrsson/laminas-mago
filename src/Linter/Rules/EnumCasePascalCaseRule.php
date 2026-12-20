<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;

use function preg_match;
use function sprintf;

final class EnumCasePascalCaseRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/enum-case-pascal-case',
            name: 'Enum case PascalCase',
            description: 'Requires enum case declarations to use PascalCase.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::EnumCase],
        );
    }

    public function lint(LintContext $context): void
    {
        $item = null;

        foreach ($context->file->getChildren($context->node) as $child) {
            if ($child->kind === NodeKind::EnumCaseItem) {
                $item = $child;
                break;
            }
        }

        if (! $item instanceof Node) {
            return;
        }

        $nameNode = $context->file->getFirstDescendant($item, NodeKind::LocalIdentifier);

        if (! $nameNode instanceof Node) {
            return;
        }

        $name = $context->file->getText($nameNode);

        if (preg_match('/^[A-Z][A-Za-z0-9]*$/', $name) === 1) {
            return;
        }

        $context->report(
            Issue::new(sprintf('Enum case "%s" must use PascalCase.', $name), $nameNode->span)
                ->withHelp('Rename the enum case using PascalCase.'),
        );
    }
}
