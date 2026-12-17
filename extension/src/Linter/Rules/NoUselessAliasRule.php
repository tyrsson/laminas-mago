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

use function ltrim;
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
            targets: [NodeKind::Use],
        );
    }

    public function lint(LintContext $context): void
    {
        $useKeyword = null;
        $useItems   = null;
        $terminator = null;

        foreach ($context->getChildren() as $child) {
            if ($child->kind === NodeKind::Keyword && $useKeyword === null) {
                $useKeyword = $child;
            }

            if ($child->kind === NodeKind::UseItems) {
                $useItems = $child;
            }

            if ($child->kind === NodeKind::Terminator) {
                $terminator = $child;
            }
        }

        if (! $useKeyword instanceof Node || ! $useItems instanceof Node) {
            return;
        }

        $sequence = null;

        foreach ($context->file->getChildren($useItems) as $child) {
            if ($child->kind === NodeKind::UseItemSequence || $child->kind === NodeKind::TypedUseItemSequence) {
                $sequence = $child;
                break;
            }
        }

        if (! $sequence instanceof Node) {
            return;
        }

        $firstItem = null;
        $itemCount = 0;

        foreach ($context->file->getChildren($sequence) as $child) {
            if ($child->kind === NodeKind::UseItem) {
                $itemCount++;

                if ($firstItem === null) {
                    $firstItem = $child;
                }
            }
        }

        if (! $firstItem instanceof Node) {
            return;
        }

        $identifier = null;
        $alias      = null;

        foreach ($context->file->getChildren($firstItem) as $child) {
            if ($child->kind === NodeKind::Identifier) {
                $identifier = $child;
            }

            if ($child->kind === NodeKind::UseItemAlias) {
                $alias = $child;
            }
        }

        if (! $identifier instanceof Node || ! $alias instanceof Node) {
            return;
        }

        $importedName  = ltrim($context->file->getText($identifier), '\\');
        $lastSeparator = strrpos($importedName, '\\');
        $shortName     = $lastSeparator === false ? $importedName : substr($importedName, $lastSeparator + 1);

        $aliasName = null;

        foreach ($context->file->getChildren($alias) as $child) {
            if ($child->kind === NodeKind::LocalIdentifier) {
                $aliasName = $context->file->getText($child);
                break;
            }
        }

        if ($aliasName === null || $aliasName !== $shortName) {
            return;
        }

        $issue = Issue::new(
            'Useless alias "' . $aliasName . '" for use of "' . $importedName . '".',
            $useKeyword->span,
        )->withHelp('Remove the alias from the import.');

        if ($itemCount === 1 && $terminator instanceof Node) {
            $issue = $issue->withEdit(TextEdit::delete(new Span($identifier->span->end, $terminator->span->start)));
        }

        $context->report($issue);
    }
}
