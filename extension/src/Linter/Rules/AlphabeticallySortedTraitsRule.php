<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;

use function count;
use function sprintf;
use function str_replace;
use function strcasecmp;
use function usort;

final class AlphabeticallySortedTraitsRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/alphabetically-sorted-traits',
            name: 'Alphabetically sorted traits',
            description: 'Requires trait use statements in a class, trait, or anonymous class to be sorted alphabetically.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Class_, NodeKind::Trait, NodeKind::AnonymousClass],
        );
    }

    public function lint(LintContext $context): void
    {
        $uses = [];

        foreach ($context->file->getChildren($context->node) as $member) {
            if ($member->kind !== NodeKind::ClassLikeMember) {
                continue;
            }

            $traitUse = $this->firstChild($context, $member, NodeKind::TraitUse);

            if (! $traitUse instanceof Node) {
                continue;
            }

            $keyword = $this->firstChild($context, $traitUse, NodeKind::Keyword);

            if (! $keyword instanceof Node) {
                continue;
            }

            $name = null;

            foreach ($context->file->getChildren($traitUse) as $child) {
                if ($child->kind === NodeKind::Identifier) {
                    $name = $context->file->getText($child);
                    break;
                }
            }

            if ($name === null) {
                continue;
            }

            $uses[] = ['name' => $name, 'keyword' => $keyword, 'node' => $traitUse];
        }

        $count = count($uses);

        for ($index = 1; $index < $count; $index++) {
            if ($this->compare($uses[$index]['name'], $uses[$index - 1]['name']) >= 0) {
                continue;
            }

            $issue = Issue::new(
                sprintf('Traits are incorrectly ordered. The first wrong one is %s', $uses[$index]['name']),
                $uses[$index]['keyword']->span,
            )->withHelp('Sort the trait use statements alphabetically.');

            $sorted = $uses;
            usort($sorted, fn(array $a, array $b): int => $this->compare($a['name'], $b['name']));

            foreach ($uses as $position => $use) {
                $replacement = $context->file->getText($sorted[$position]['node']);

                if ($replacement === $context->file->getText($use['node'])) {
                    continue;
                }

                $issue = $issue->withEdit(TextEdit::replace($use['node']->span, $replacement));
            }

            $context->report($issue);

            return;
        }
    }

    private function compare(string $a, string $b): int
    {
        return strcasecmp(str_replace('\\', ' ', $a), str_replace('\\', ' ', $b));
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
}
