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

use function count;
use function preg_match;
use function strtolower;
use function trim;

final class ElseIfKeywordRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/elseif-keyword',
            name: 'Elseif keyword',
            description: 'Requires elseif instead of else if.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::IfStatementBodyElseClause],
        );
    }

    public function lint(LintContext $context): void
    {
        $elseKeyword = null;
        $statement   = null;

        foreach ($context->getChildren() as $child) {
            if ($child->kind === NodeKind::Keyword && strtolower($context->file->getText($child)) === 'else') {
                $elseKeyword = $child;
            }

            if ($child->kind === NodeKind::Statement) {
                $statement = $child;
            }
        }

        if ($elseKeyword === null || $statement === null) {
            return;
        }

        $statementChildren = $context->file->getChildren($statement);

        if (count($statementChildren) !== 1 || $statementChildren[0]->kind !== NodeKind::If) {
            return;
        }

        $ifKeyword = null;

        foreach ($context->file->getChildren($statementChildren[0]) as $child) {
            if ($child->kind !== NodeKind::Keyword) {
                continue;
            }

            if (strtolower(trim($context->file->getText($child))) === 'if') {
                $ifKeyword = $child;
                break;
            }
        }

        if ($ifKeyword === null) {
            return;
        }

        $span = new Span($elseKeyword->span->start, $ifKeyword->span->end);

        if (preg_match('/^else\s+if$/i', $context->file->getText($span)) !== 1) {
            return;
        }

        $context->report(
            Issue::new('Use elseif instead of else if.', $span)
                ->withHelp('Replace else if with elseif.')
                ->withEdit(TextEdit::replace($span, 'elseif')),
        );
    }
}
