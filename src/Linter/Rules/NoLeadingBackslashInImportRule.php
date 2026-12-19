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

use function str_starts_with;

final class NoLeadingBackslashInImportRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/no-leading-backslash-in-import',
            name: 'No leading backslash in import',
            description: 'Disallows leading backslashes in namespace import declarations.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Use],
        );
    }

    public function lint(LintContext $context): void
    {
        $file = $context->file;

        foreach ($file->getDescendants($context->node, NodeKind::FullyQualifiedIdentifier) as $identifier) {
            $text = $file->getText($identifier);

            if (! str_starts_with($text, '\\')) {
                continue;
            }

            $backslash = new Span($identifier->span->start, $identifier->span->start + 1);

            $context->report(
                Issue::new('Import must not start with a leading backslash.', $backslash)
                    ->withHelp('Remove the leading backslash from the import name.')
                    ->withEdit(TextEdit::delete($backslash)),
            );
        }
    }
}
