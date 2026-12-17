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

use function array_flip;
use function get_defined_functions;
use function sprintf;
use function strrpos;
use function strtolower;

final class LowercasePhpFunctionRule implements Rule
{
    /** @var array<string, int> */
    private array $builtInFunctions;

    public function __construct()
    {
        /** @var array<string, int> $builtInFunctions */
        $builtInFunctions       = array_flip(get_defined_functions()['internal']);
        $this->builtInFunctions = $builtInFunctions;
    }

    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/lowercase-php-function',
            name: 'Lowercase PHP function',
            description: 'Requires native PHP function calls and function imports to be lowercase.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Use, NodeKind::FunctionCall, NodeKind::FunctionPartialApplication],
        );
    }

    public function lint(LintContext $context): void
    {
        if ($context->node->kind === NodeKind::Use) {
            $this->lintUse($context);

            return;
        }

        $this->lintCall($context);
    }

    private function lintUse(LintContext $context): void
    {
        $useItems = $this->firstChild($context, $context->node, NodeKind::UseItems);

        if (! $useItems instanceof Node) {
            return;
        }

        $sequence = null;

        foreach ($context->file->getChildren($useItems) as $child) {
            if ($child->kind === NodeKind::TypedUseItemSequence) {
                $sequence = $child;
                break;
            }
        }

        if (! $sequence instanceof Node) {
            return;
        }

        $useType = $this->firstChild($context, $sequence, NodeKind::UseType);

        if (! $useType instanceof Node) {
            return;
        }

        $keyword = $this->firstChild($context, $useType, NodeKind::Keyword);

        if (! $keyword instanceof Node || $context->file->getText($keyword) !== 'function') {
            return;
        }

        $useItem = $this->firstChild($context, $sequence, NodeKind::UseItem);

        if (! $useItem instanceof Node) {
            return;
        }

        $identifier = $this->firstChild($context, $useItem, NodeKind::Identifier);

        if (! $identifier instanceof Node) {
            return;
        }

        $localName = $this->firstChild($context, $identifier, NodeKind::LocalIdentifier);

        if (! $localName instanceof Node) {
            return;
        }

        $this->reportUppercase(
            $context,
            $localName,
            'Use statements for PHP native functions must be lowercase; expected "%s" but found "%s"',
        );
    }

    private function lintCall(LintContext $context): void
    {
        $expression = $this->firstChild($context, $context->node, NodeKind::Expression);

        if (! $expression instanceof Node) {
            return;
        }

        $identifier = $this->firstChild($context, $expression, NodeKind::Identifier);

        if (! $identifier instanceof Node) {
            return;
        }

        $nameNode = $this->firstChild($context, $identifier, NodeKind::LocalIdentifier);

        if (! $nameNode instanceof Node) {
            $fullyQualified = $this->firstChild($context, $identifier, NodeKind::FullyQualifiedIdentifier);

            if (! $fullyQualified instanceof Node) {
                return;
            }

            $text = $context->file->getText($fullyQualified);

            if (strrpos($text, '\\', 1) !== false) {
                return;
            }

            $nameNode = new Span($fullyQualified->span->start + 1, $fullyQualified->span->end);

            $this->reportUppercase(
                $context,
                $nameNode,
                'Calls to PHP native functions must be lowercase; expected "%s" but found "%s"',
            );

            return;
        }

        $this->reportUppercase(
            $context,
            $nameNode,
            'Calls to PHP native functions must be lowercase; expected "%s" but found "%s"',
        );
    }

    private function firstChild(LintContext $context, Node $parent, NodeKind $kind): ?Node
    {
        foreach ($context->file->getChildren($parent) as $child) {
            if ($child->kind === $kind) {
                return $child;
            }
        }

        return null;
    }

    private function reportUppercase(LintContext $context, Node|Span $nameNode, string $messageTemplate): void
    {
        $span = $nameNode instanceof Node ? $nameNode->span : $nameNode;
        $name = $context->file->getText($span);

        $expected = strtolower($name);

        if ($name === $expected || ! isset($this->builtInFunctions[$expected])) {
            return;
        }

        $context->report(
            Issue::new(
                sprintf($messageTemplate, $expected, $name),
                $span,
            )->withHelp('Use ' . $expected . ' instead.')
                ->withEdit(TextEdit::replace($span, $expected)),
        );
    }
}
