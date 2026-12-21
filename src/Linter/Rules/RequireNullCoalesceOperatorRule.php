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

use function count;
use function str_ends_with;
use function str_starts_with;
use function strpos;
use function strtolower;
use function substr;

final class RequireNullCoalesceOperatorRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/require-null-coalesce-operator',
            name: 'Require null coalesce operator',
            description: 'Requires the null coalesce operator instead of an isset ternary or null comparison ternary.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Conditional],
        );
    }

    public function lint(LintContext $context): void
    {
        /** @var list<Node> $expressions */
        $expressions = [];

        foreach ($context->file->getChildren($context->node) as $child) {
            if ($child->kind === NodeKind::Expression) {
                $expressions[] = $child;
            }
        }

        if (count($expressions) !== 3) {
            return;
        }

        $conditionExpression = $expressions[0];
        $thenExpression      = $expressions[1];
        $elseExpression      = $expressions[2];

        $replacement = $this->replacement($context, $conditionExpression, $thenExpression, $elseExpression);

        if ($replacement === null) {
            return;
        }

        $between = substr(
            $context->file->contents,
            $conditionExpression->span->end,
            $thenExpression->span->start - $conditionExpression->span->end,
        );
        $questionOffset = strpos($between, '?');

        if ($questionOffset === false) {
            return;
        }

        $questionStart = $conditionExpression->span->end + $questionOffset;

        $context->report(
            Issue::new(
                'Use null coalesce operator instead of ternary operator.',
                new Span($questionStart, $questionStart + 1),
            )->withHelp('Replace the ternary with the null coalesce operator.')
                ->withEdit(TextEdit::replace($context->node->span, $replacement)),
        );
    }

    private function replacement(
        LintContext $context,
        Node $conditionExpression,
        Node $thenExpression,
        Node $elseExpression,
    ): string|null {
        $condition = $this->valueNode($context, $conditionExpression);

        if ($condition->kind === NodeKind::IssetConstruct) {
            return $this->issetReplacement($context, $condition, $thenExpression, $elseExpression);
        }

        if ($condition->kind === NodeKind::UnaryPrefix) {
            $children = $context->file->getChildren($condition);

            if (
                count($children) === 2
                && $children[0]->kind === NodeKind::UnaryPrefixOperator
                && $this->isCast($context, $children[0])
            ) {
                $operand = $this->valueNode($context, $children[1]);

                if ($operand->kind === NodeKind::IssetConstruct) {
                    return $this->issetReplacement($context, $operand, $thenExpression, $elseExpression);
                }
            }

            return null;
        }

        if ($condition->kind === NodeKind::Binary) {
            return $this->identicalReplacement($context, $condition, $thenExpression, $elseExpression);
        }

        return null;
    }

    private function issetReplacement(
        LintContext $context,
        Node $isset,
        Node $thenExpression,
        Node $elseExpression,
    ): string|null {
        /** @var list<Node> $arguments */
        $arguments = [];

        foreach ($context->file->getChildren($isset) as $child) {
            if ($child->kind === NodeKind::Expression) {
                $arguments[] = $child;
            }
        }

        if (count($arguments) !== 1) {
            return null;
        }

        if (! $this->sameExpression($context, $arguments[0], $thenExpression)) {
            return null;
        }

        return $context->file->getText($arguments[0]) . ' ?? ' . $context->file->getText($elseExpression);
    }

    private function identicalReplacement(
        LintContext $context,
        Node $binary,
        Node $thenExpression,
        Node $elseExpression,
    ): string|null {
        /** @var list<Node> $operands */
        $operands = [];
        $operator = null;

        foreach ($context->file->getChildren($binary) as $child) {
            if ($child->kind === NodeKind::Expression) {
                $operands[] = $child;
            }

            if ($child->kind === NodeKind::BinaryOperator) {
                $operator = $child;
            }
        }

        if (count($operands) !== 2 || ! $operator instanceof Node) {
            return null;
        }

        $operatorText = $context->file->getText($operator);

        if ($operatorText !== '===' && $operatorText !== '!==') {
            return null;
        }

        $left  = $this->valueNode($context, $operands[0]);
        $right = $this->valueNode($context, $operands[1]);

        $leftIsNull  = $this->isNull($context, $left);
        $rightIsNull = $this->isNull($context, $right);

        if ($leftIsNull === $rightIsNull) {
            return null;
        }

        $variable = $leftIsNull ? $right : $left;

        if (! $this->isIdentifierExpression($context, $variable)) {
            return null;
        }

        $comparedExpression = $operatorText === '===' ? $elseExpression : $thenExpression;

        if (! $this->sameExpression($context, $variable, $comparedExpression)) {
            return null;
        }

        $valueExpression = $operatorText === '===' ? $thenExpression : $elseExpression;

        return $context->file->getText($variable) . ' ?? ' . $context->file->getText($valueExpression);
    }

    private function isCast(LintContext $context, Node $operator): bool
    {
        if ($operator->kind !== NodeKind::UnaryPrefixOperator) {
            return false;
        }

        $text = $context->file->getText($operator);

        return str_starts_with($text, '(') && str_ends_with($text, ')');
    }

    private function isNull(LintContext $context, Node $node): bool
    {
        return $node->kind === NodeKind::Literal && strtolower($context->file->getText($node)) === 'null';
    }

    private function isIdentifierExpression(LintContext $context, Node $node): bool
    {
        if ($node->kind === NodeKind::Call) {
            return $this->isSupportedCall($context, $node);
        }

        return match ($node->kind) {
            NodeKind::Variable,
            NodeKind::PropertyAccess,
            NodeKind::NullSafePropertyAccess,
            NodeKind::StaticPropertyAccess,
            NodeKind::ArrayAccess,
            NodeKind::ClassConstantAccess,
            NodeKind::ConstantAccess,
                => true,
            default => false,
        };
    }

    private function isSupportedCall(LintContext $context, Node $call): bool
    {
        $children = $context->file->getChildren($call);

        if (count($children) !== 1) {
            return false;
        }

        $inner         = $children[0];
        $innerChildren = $context->file->getChildren($inner);

        if ($inner->kind === NodeKind::FunctionCall) {
            $calleeExpression = $this->firstExpression($innerChildren);

            if (! $calleeExpression instanceof Node) {
                return false;
            }

            $callee         = $this->valueNode($context, $calleeExpression);
            $calleeChildren = $context->file->getChildren($callee);

            return (
                $callee->kind === NodeKind::Identifier
                    && count($calleeChildren) === 1
                    && $calleeChildren[0]->kind === NodeKind::LocalIdentifier
            );
        }

        if (
            $inner->kind !== NodeKind::MethodCall
            && $inner->kind !== NodeKind::NullSafeMethodCall
            && $inner->kind !== NodeKind::StaticMethodCall
        ) {
            return false;
        }

        $receiverExpression = $this->firstExpression($innerChildren);

        if (! $receiverExpression instanceof Node) {
            return false;
        }

        $receiver = $this->valueNode($context, $receiverExpression);

        if ($inner->kind === NodeKind::StaticMethodCall && $receiver->kind === NodeKind::Identifier) {
            return true;
        }

        return match ($receiver->kind) {
            NodeKind::Variable,
            NodeKind::PropertyAccess,
            NodeKind::NullSafePropertyAccess,
            NodeKind::StaticPropertyAccess,
            NodeKind::ArrayAccess,
            NodeKind::ClassConstantAccess,
            NodeKind::ConstantAccess,
                => true,
            default => false,
        };
    }

    /**
     * @param list<Node> $children
     */
    private function firstExpression(array $children): Node|null
    {
        foreach ($children as $child) {
            if ($child->kind === NodeKind::Expression) {
                return $child;
            }
        }

        return null;
    }

    private function sameExpression(LintContext $context, Node $a, Node $b): bool
    {
        return $this->sameNode($context, $this->valueNode($context, $a), $this->valueNode($context, $b));
    }

    private function sameNode(LintContext $context, Node $a, Node $b): bool
    {
        if ($a->kind !== $b->kind) {
            return false;
        }

        $aChildren = $context->file->getChildren($a);
        $bChildren = $context->file->getChildren($b);

        if ($aChildren === [] || $bChildren === []) {
            return (
                $aChildren === [] && $bChildren === [] && $context->file->getText($a) === $context->file->getText($b)
            );
        }

        if (count($aChildren) !== count($bChildren)) {
            return false;
        }

        foreach ($aChildren as $index => $child) {
            if (! $this->sameNode($context, $child, $bChildren[$index])) {
                return false;
            }
        }

        return true;
    }

    private function valueNode(LintContext $context, Node $node): Node
    {
        while (
            $node->kind === NodeKind::Expression
            || $node->kind === NodeKind::Construct
            || $node->kind === NodeKind::Access
        ) {
            $children = $context->file->getChildren($node);

            if (count($children) !== 1) {
                break;
            }

            $node = $children[0];
        }

        return $node;
    }
}
