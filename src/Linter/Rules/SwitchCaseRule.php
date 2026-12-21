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
use Mago\Sdk\Syntax\SourceFile;
use Mago\Sdk\Syntax\Trivia;

use function count;
use function in_array;

final class SwitchCaseRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/switch-case',
            name: 'Switch case',
            description: 'Enforces switch case termination, fall-through comments, and unbracketed case bodies.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    public function lint(LintContext $context): void
    {
        $file   = $context->file;
        $trivia = $file->getTrivia();

        foreach ($file->getNodes(NodeKind::Switch) as $switch) {
            $this->lintSwitch($context, $file, $switch, $trivia);
        }
    }

    /**
     * @param list<Trivia> $trivia
     */
    private function lintSwitch(LintContext $context, SourceFile $file, Node $switch, array $trivia): void
    {
        $cases = $this->switchCases($file, $switch);
        $count = count($cases);

        foreach ($cases as $index => $case) {
            $clause = $this->caseClause($file, $case);

            if ($clause === null) {
                continue;
            }

            $statements = $this->caseStatements($file, $clause);

            foreach ($statements as $statement) {
                $block = $this->firstChild($file, $statement, NodeKind::Block);

                if ($block === null) {
                    continue;
                }

                $context->report(
                    Issue::new('Switch case bodies must not be wrapped in braces.', $block->span)
                        ->withHelp('Remove the braces around the case body.'),
                );
            }

            if ($statements === []) {
                continue;
            }

            $lastStatement = $statements[count($statements) - 1];

            if ($this->statementTerminates($file, $lastStatement)) {
                continue;
            }

            if ($index < ($count - 1)) {
                $nextCase = $cases[$index + 1];

                if ($this->hasCommentBetween($trivia, $lastStatement->span->end, $nextCase->span->start)) {
                    continue;
                }

                $this->reportCaseIssue(
                    $context,
                    $file,
                    $clause,
                    'Non-empty switch cases must end with a terminating statement or a deliberate fall-through comment.',
                    'Add a terminating statement such as break or return, or a comment such as // No break for intentional fall-through.',
                );

                continue;
            }

            $this->reportCaseIssue(
                $context,
                $file,
                $clause,
                'Non-empty switch cases must end with a terminating statement, including the final case.',
                'Add a break, return, throw, or similar terminating statement.',
            );
        }
    }

    /**
     * @return list<Node>
     */
    private function switchCases(SourceFile $file, Node $switch): array
    {
        $body = $this->firstChild($file, $switch, NodeKind::SwitchBody);

        if ($body === null) {
            return [];
        }

        $container = $body;

        foreach ($file->getChildren($body) as $child) {
            if (
                $child->kind === NodeKind::SwitchBraceDelimitedBody
                || $child->kind === NodeKind::SwitchColonDelimitedBody
            ) {
                $container = $child;
                break;
            }
        }

        $cases = [];

        foreach ($file->getChildren($container) as $child) {
            if ($child->kind === NodeKind::SwitchCase) {
                $cases[] = $child;
            }
        }

        return $cases;
    }

    private function caseClause(SourceFile $file, Node $case): Node|null
    {
        foreach ($file->getChildren($case) as $child) {
            if ($child->kind === NodeKind::SwitchExpressionCase || $child->kind === NodeKind::SwitchDefaultCase) {
                return $child;
            }
        }

        return null;
    }

    /**
     * @return list<Node>
     */
    private function caseStatements(SourceFile $file, Node $clause): array
    {
        $statements = [];

        foreach ($file->getChildren($clause) as $child) {
            if ($child->kind === NodeKind::Statement) {
                $statements[] = $child;
            }
        }

        return $statements;
    }

    /**
     * @param list<Trivia> $trivia
     */
    private function hasCommentBetween(array $trivia, int $start, int $end): bool
    {
        foreach ($trivia as $comment) {
            if ($comment->span->start >= $start && $comment->span->end <= $end) {
                return true;
            }
        }

        return false;
    }

    private function reportCaseIssue(
        LintContext $context,
        SourceFile $file,
        Node $clause,
        string $message,
        string $help,
    ): void {
        $keyword = $this->firstChild($file, $clause, NodeKind::Keyword);
        $span    = $keyword === null ? $clause->span : $keyword->span;

        $context->report(Issue::new($message, $span)->withHelp($help));
    }

    private function firstChild(SourceFile $file, Node $parent, NodeKind $kind): Node|null
    {
        foreach ($file->getChildren($parent) as $child) {
            if ($child->kind === $kind) {
                return $child;
            }
        }

        return null;
    }

    private function statementTerminates(SourceFile $file, Node $statement): bool
    {
        $node = $statement;

        if ($node->kind === NodeKind::Statement) {
            $children = $file->getChildren($node);

            if ($children === []) {
                return false;
            }

            $node = $children[0];
        }

        if (
            $node->kind === NodeKind::Return
            || $node->kind === NodeKind::Break
            || $node->kind === NodeKind::Continue
            || $node->kind === NodeKind::Goto
            || $node->kind === NodeKind::Throw
            || $node->kind === NodeKind::ExitConstruct
            || $node->kind === NodeKind::DieConstruct
        ) {
            return true;
        }

        return match ($node->kind) {
            NodeKind::ExpressionStatement => $this->expressionTerminates($file, $node),
            NodeKind::Block               => $this->blockTerminates($file, $node),
            NodeKind::If                  => $this->ifTerminates($file, $node),
            NodeKind::Try                 => $this->tryTerminates($file, $node),
            NodeKind::Switch              => $this->switchTerminates($file, $node),
            default                       => false,
        };
    }

    private function expressionTerminates(SourceFile $file, Node $statement): bool
    {
        foreach ($file->getChildren($statement) as $child) {
            if ($child->kind !== NodeKind::Expression) {
                continue;
            }

            foreach ($file->getChildren($child) as $expression) {
                if (
                    $expression->kind === NodeKind::Throw
                    || $expression->kind === NodeKind::ExitConstruct
                    || $expression->kind === NodeKind::DieConstruct
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    private function blockTerminates(SourceFile $file, Node $block): bool
    {
        $statements = [];

        foreach ($file->getChildren($block) as $child) {
            if ($child->kind === NodeKind::Statement) {
                $statements[] = $child;
            }
        }

        if ($statements === []) {
            return false;
        }

        return $this->statementTerminates($file, $statements[count($statements) - 1]);
    }

    private function ifTerminates(SourceFile $file, Node $if): bool
    {
        $body = $this->firstChild($file, $if, NodeKind::IfBody);

        if ($body === null) {
            return false;
        }

        $container = $body;

        foreach ($file->getChildren($body) as $child) {
            if ($child->kind === NodeKind::IfStatementBody || $child->kind === NodeKind::IfColonDelimitedBody) {
                $container = $child;
                break;
            }
        }

        $branches = [];
        $hasElse  = false;

        foreach ($file->getChildren($container) as $child) {
            if ($child->kind === NodeKind::Statement) {
                $branches[] = $child;
                continue;
            }

            if (
                in_array(
                    $child->kind,
                    [NodeKind::IfStatementBodyElseIfClause, NodeKind::IfColonDelimitedBodyElseIfClause],
                    true,
                )
            ) {
                $statement = $this->firstChild($file, $child, NodeKind::Statement);

                if ($statement === null) {
                    return false;
                }

                $branches[] = $statement;
                continue;
            }

            if (
                in_array(
                    $child->kind,
                    [NodeKind::IfStatementBodyElseClause, NodeKind::IfColonDelimitedBodyElseClause],
                    true,
                )
            ) {
                $hasElse   = true;
                $statement = $this->firstChild($file, $child, NodeKind::Statement);

                if ($statement === null) {
                    return false;
                }

                $branches[] = $statement;
            }
        }

        if (! $hasElse || $branches === []) {
            return false;
        }

        foreach ($branches as $branch) {
            if (! $this->statementTerminates($file, $branch)) {
                return false;
            }
        }

        return true;
    }

    private function tryTerminates(SourceFile $file, Node $try): bool
    {
        $tryBlock = $this->firstChild($file, $try, NodeKind::Block);

        if ($tryBlock === null) {
            return false;
        }

        $catches = [];
        $finally = null;

        foreach ($file->getChildren($try) as $child) {
            if ($child->kind === NodeKind::TryCatchClause) {
                $block = $this->firstChild($file, $child, NodeKind::Block);

                if ($block === null) {
                    return false;
                }

                $catches[] = $block;
                continue;
            }

            if ($child->kind === NodeKind::TryFinallyClause) {
                $block = $this->firstChild($file, $child, NodeKind::Block);

                if ($block === null) {
                    return false;
                }

                $finally = $block;
            }
        }

        if ($finally !== null && $this->blockTerminates($file, $finally)) {
            return true;
        }

        if (! $this->blockTerminates($file, $tryBlock)) {
            return false;
        }

        foreach ($catches as $catch) {
            if (! $this->blockTerminates($file, $catch)) {
                return false;
            }
        }

        return true;
    }

    private function switchTerminates(SourceFile $file, Node $switch): bool
    {
        $cases = $this->switchCases($file, $switch);

        if ($cases === []) {
            return false;
        }

        $hasDefault = false;

        foreach ($cases as $case) {
            $clause = $this->caseClause($file, $case);

            if ($clause === null) {
                continue;
            }

            if ($clause->kind === NodeKind::SwitchDefaultCase) {
                $hasDefault = true;
            }
        }

        if (! $hasDefault) {
            return false;
        }

        $lastClause = $this->caseClause($file, $cases[count($cases) - 1]);

        if ($lastClause === null) {
            return false;
        }

        $statements = $this->caseStatements($file, $lastClause);

        if ($statements === []) {
            return false;
        }

        return $this->statementTerminates($file, $statements[count($statements) - 1]);
    }
}
