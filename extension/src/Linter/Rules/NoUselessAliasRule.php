<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;

use function strcasecmp;
use function strrpos;
use function substr;

final class NoUselessAliasRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/no-useless-alias',
            name: 'No useless alias',
            description: 'Disallows import aliases that are identical to the imported name.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::UseItem],
        );
    }

    public function lint(LintContext $context): void
    {
        $identifier = null;
        $alias      = null;

        foreach ($context->getChildren() as $child) {
            if ($child->kind === NodeKind::Identifier) {
                $identifier = $child;
            }

            if ($child->kind === NodeKind::UseItemAlias) {
                $alias = $child;
            }
        }

        if ($identifier === null || $alias === null) {
            return;
        }

        $importedName  = $context->file->getText($identifier);
        $lastSeparator = strrpos($importedName, '\\');
        $shortName     = $lastSeparator === false ? $importedName : substr($importedName, $lastSeparator + 1);

        $aliasName = null;

        foreach ($context->file->getChildren($alias) as $child) {
            if ($child->kind === NodeKind::LocalIdentifier) {
                $aliasName = $context->file->getText($child);
                break;
            }
        }

        if ($aliasName === null || strcasecmp($aliasName, $shortName) !== 0) {
            return;
        }

        $context->report(
            Issue::new(
                'Import alias ' . $aliasName . ' is identical to the imported name and is useless.',
                $alias->span,
            )
                ->withHelp('Remove the alias from the import.'),
        );
    }
}
