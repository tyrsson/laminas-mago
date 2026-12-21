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

final class NoEmptyStatementRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/no-empty-statement',
            name: 'No empty statement',
            description: 'Disallows empty non-loop control structure bodies, except empty catch blocks.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [
                NodeKind::If,
                NodeKind::IfStatementBodyElseIfClause,
                NodeKind::IfStatementBodyElseClause,
                NodeKind::IfColonDelimitedBodyElseIfClause,
                NodeKind::IfColonDelimitedBodyElseClause,
                NodeKind::Switch,
                NodeKind::Match,
                NodeKind::Try,
                NodeKind::TryFinallyClause,
            ],
        );
    }

    public function lint(LintContext $context): void
    {
        if ($context->node->kind === NodeKind::If) {
            $this->lintIf($context);

            return;
        }

        if (
            $context->node->kind === NodeKind::IfStatementBodyElseIfClause
            || $context->node->kind === NodeKind::IfStatementBodyElseClause
        ) {
            $this->lintRegularClause($context);

            return;
        }

        if (
            $context->node->kind === NodeKind::IfColonDelimitedBodyElseIfClause
            || $context->node->kind === NodeKind::IfColonDelimitedBodyElseClause
        ) {
            $this->lintColonClause($context);

            return;
        }

        if ($context->node->kind === NodeKind::Switch) {
            $this->lintSwitch($context);

            return;
        }

        if ($context->node->kind === NodeKind::Match) {
            $this->lintMatch($context);

            return;
        }

        if ($context->node->kind === NodeKind::Try) {
            $this->lintTry($context);

            return;
        }

        if ($context->node->kind === NodeKind::TryFinallyClause) {
            $this->lintFinally($context);
        }
    }

    private function lintIf(LintContext $context): void
    {
        $keyword = $this->firstChildOfKind($context, $context->node, NodeKind::Keyword);
        $ifBody  = $this->firstChildOfKind($context, $context->node, NodeKind::IfBody);

        if (! $keyword instanceof Node || ! $ifBody instanceof Node) {
            return;
        }

        foreach ($context->file->getChildren($ifBody) as $body) {
            if ($body->kind === NodeKind::IfStatementBody) {
                $statement = $this->firstChildOfKind($context, $body, NodeKind::Statement);

                if ($statement instanceof Node && $this->isEmptyBlock($context, $statement)) {
                    $this->reportEmpty($context, $keyword, 'IF');
                }

                return;
            }

            if ($body->kind === NodeKind::IfColonDelimitedBody) {
                if (! $this->hasChildOfKind($context, $body, NodeKind::Statement)) {
                    $this->reportEmpty($context, $keyword, 'IF');
                }

                return;
            }
        }
    }

    private function lintRegularClause(LintContext $context): void
    {
        $keyword   = $this->firstChildOfKind($context, $context->node, NodeKind::Keyword);
        $statement = $this->firstChildOfKind($context, $context->node, NodeKind::Statement);

        if (! $keyword instanceof Node || ! $statement instanceof Node || ! $this->isEmptyBlock($context, $statement)) {
            return;
        }

        $label = $context->node->kind === NodeKind::IfStatementBodyElseIfClause ? 'ELSEIF' : 'ELSE';
        $this->reportEmpty($context, $keyword, $label);
    }

    private function lintColonClause(LintContext $context): void
    {
        $keyword = $this->firstChildOfKind($context, $context->node, NodeKind::Keyword);

        if (! $keyword instanceof Node || $this->hasChildOfKind($context, $context->node, NodeKind::Statement)) {
            return;
        }

        $label = $context->node->kind === NodeKind::IfColonDelimitedBodyElseIfClause ? 'ELSEIF' : 'ELSE';
        $this->reportEmpty($context, $keyword, $label);
    }

    private function lintSwitch(LintContext $context): void
    {
        $keyword    = $this->firstChildOfKind($context, $context->node, NodeKind::Keyword);
        $switchBody = $this->firstChildOfKind($context, $context->node, NodeKind::SwitchBody);

        if (! $keyword instanceof Node || ! $switchBody instanceof Node) {
            return;
        }

        foreach ($context->file->getChildren($switchBody) as $body) {
            if (
                $body->kind !== NodeKind::SwitchBraceDelimitedBody
                && $body->kind !== NodeKind::SwitchColonDelimitedBody
            ) {
                continue;
            }

            if (
                ! $this->hasChildOfKind($context, $body, NodeKind::SwitchCase)
                && ! $this->hasChildOfKind($context, $body, NodeKind::SwitchDefaultCase)
            ) {
                $this->reportEmpty($context, $keyword, 'SWITCH');
            }

            return;
        }
    }

    private function lintMatch(LintContext $context): void
    {
        $keyword = $this->firstChildOfKind($context, $context->node, NodeKind::Keyword);

        if (! $keyword instanceof Node) {
            return;
        }

        if (
            $this->hasChildOfKind($context, $context->node, NodeKind::MatchArm)
            || $this->hasChildOfKind($context, $context->node, NodeKind::MatchDefaultArm)
        ) {
            return;
        }

        $this->reportEmpty($context, $keyword, 'MATCH');
    }

    private function lintTry(LintContext $context): void
    {
        $keyword = $this->firstChildOfKind($context, $context->node, NodeKind::Keyword);
        $block   = $this->firstChildOfKind($context, $context->node, NodeKind::Block);

        if (! $keyword instanceof Node || ! $block instanceof Node || $context->file->getChildren($block) !== []) {
            return;
        }

        $this->reportEmpty($context, $keyword, 'TRY');
    }

    private function lintFinally(LintContext $context): void
    {
        $keyword = $this->firstChildOfKind($context, $context->node, NodeKind::Keyword);
        $block   = $this->firstChildOfKind($context, $context->node, NodeKind::Block);

        if (! $keyword instanceof Node || ! $block instanceof Node || $context->file->getChildren($block) !== []) {
            return;
        }

        $this->reportEmpty($context, $keyword, 'FINALLY');
    }

    private function isEmptyBlock(LintContext $context, Node $statement): bool
    {
        $block = $this->firstChildOfKind($context, $statement, NodeKind::Block);

        return $block instanceof Node && $context->file->getChildren($block) === [];
    }

    private function firstChildOfKind(LintContext $context, Node $parent, NodeKind $kind): Node|null
    {
        foreach ($context->file->getChildren($parent) as $child) {
            if ($child->kind === $kind) {
                return $child;
            }
        }

        return null;
    }

    private function hasChildOfKind(LintContext $context, Node $parent, NodeKind $kind): bool
    {
        return $this->firstChildOfKind($context, $parent, $kind) instanceof Node;
    }

    private function reportEmpty(LintContext $context, Node $keyword, string $label): void
    {
        $context->report(Issue::new('Empty ' . $label . ' statement detected', $keyword->span));
    }
}
