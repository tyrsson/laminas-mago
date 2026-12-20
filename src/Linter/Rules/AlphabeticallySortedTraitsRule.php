<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Laminas\MagoExtension\Linter\Support\SourceLayout;
use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\Trivia;

use function count;
use function implode;
use function sprintf;
use function str_replace;
use function strcasecmp;
use function substr;
use function substr_count;
use function trim;
use function usort;

final class AlphabeticallySortedTraitsRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/alphabetically-sorted-traits',
            name: 'Alphabetically sorted traits',
            description: 'Requires trait use statements in a class, trait, or anonymous class to be declared together and sorted alphabetically.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Class_, NodeKind::Trait, NodeKind::AnonymousClass],
        );
    }

    public function lint(LintContext $context): void
    {
        $uses        = [];
        $memberIndex = 0;

        foreach ($context->file->getChildren($context->node) as $member) {
            if ($member->kind !== NodeKind::ClassLikeMember) {
                continue;
            }

            $position = $memberIndex++;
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

            $uses[] = [
                'name'    => $name,
                'sortKey' => str_replace('\\', ' ', $name),
                'keyword' => $keyword,
                'node'    => $traitUse,
                'member'  => $position,
            ];
        }

        $count = count($uses);

        if ($count === 0) {
            return;
        }

        $firstMisplaced = null;

        for ($index = 1; $index < $count; $index++) {
            if ($uses[$index]['member'] !== ($uses[$index - 1]['member'] + 1)) {
                $firstMisplaced = $uses[$index];
                break;
            }
        }

        if ($firstMisplaced !== null) {
            $issue = Issue::new(
                'Traits must be declared together.',
                $firstMisplaced['keyword']->span,
            )->withHelp('Declare all trait use statements together and sort them alphabetically.');

            $edits = $this->groupedEdits($context, $uses);

            if ($edits !== null) {
                foreach ($edits as $edit) {
                    $issue = $issue->withEdit($edit);
                }
            }

            $context->report($issue);

            return;
        }

        for ($index = 1; $index < $count; $index++) {
            if (strcasecmp($uses[$index]['sortKey'], $uses[$index - 1]['sortKey']) >= 0) {
                continue;
            }

            $issue = Issue::new(
                sprintf('Traits are incorrectly ordered. The first wrong one is %s', $uses[$index]['name']),
                $uses[$index]['keyword']->span,
            )->withHelp('Sort the trait use statements alphabetically.');

            $sorted     = $uses;
            $contents   = $context->file->contents;
            $layout     = new SourceLayout($contents);
            $lineStarts = [];
            $sharedLine = false;

            foreach ($uses as $use) {
                $useLineStart = $layout->lineStart($use['node']->span->start);

                if (isset($lineStarts[$useLineStart])) {
                    $sharedLine = true;
                    break;
                }

                $lineStarts[$useLineStart] = true;
            }

            if ($sharedLine) {
                $context->report($issue);

                return;
            }

            usort($sorted, fn(array $a, array $b): int => strcasecmp($a['sortKey'], $b['sortKey']));

            foreach ($uses as $position => $use) {
                $slotEnd  = $layout->lineEnd($use['node']->span->end);
                $slot     = new Span($use['node']->span->start, $slotEnd);
                $slotText = substr($contents, $slot->start, $slot->length());

                $sortedNode = $sorted[$position]['node'];
                $suffixEnd  = $layout->lineEnd($sortedNode->span->end);
                $replacement =
                    $context->file->getText($sortedNode)
                    . substr($contents, $sortedNode->span->end, $suffixEnd - $sortedNode->span->end);

                if ($replacement === $slotText) {
                    continue;
                }

                $issue = $issue->withEdit(TextEdit::replace($slot, $replacement));
            }

            $context->report($issue);

            return;
        }
    }

    /**
     * @param list<array{name: string, sortKey: string, keyword: Node, node: Node, member: int}> $uses
     *
     * @return list<TextEdit>|null
     */
    private function groupedEdits(LintContext $context, array $uses): ?array
    {
        $contents  = $context->file->contents;
        $layout    = new SourceLayout($contents);
        $trivia    = $context->file->getTrivia();
        $first     = $uses[0];
        $lineStart = $layout->lineStart($first['node']->span->start);
        $prefix    = substr($contents, $lineStart, $first['node']->span->start - $lineStart);

        if (trim($prefix) !== '') {
            return null;
        }

        $indent = $prefix;

        foreach ($uses as $use) {
            $lineEnd = $layout->lineEnd($use['node']->span->end);
            $suffix  = substr($contents, $use['node']->span->end, $lineEnd - $use['node']->span->end);

            if (trim($suffix) !== '') {
                return null;
            }

            if ($this->hasLeadingComment($layout, $trivia, $use['node'])) {
                return null;
            }
        }

        $sorted = $uses;
        usort($sorted, fn(array $a, array $b): int => strcasecmp($a['sortKey'], $b['sortKey']));

        $lines = [];

        foreach ($sorted as $use) {
            $lines[] = $context->file->getText($use['node']);
        }

        $edits = [
            TextEdit::replace(
                $first['node']->span,
                implode("\n" . $indent, $lines) . "\n",
            ),
        ];

        $count = count($uses);

        for ($index = 1; $index < $count; $index++) {
            $node      = $uses[$index]['node'];
            $lineStart = $layout->lineStart($node->span->start);
            $lineEnd   = $layout->lineEnd($node->span->end);
            $prefix    = substr($contents, $lineStart, $node->span->start - $lineStart);
            $suffix    = substr($contents, $node->span->end, $lineEnd - $node->span->end);

            if (trim($prefix) === '' && trim($suffix) === '') {
                $deleteEnd = $lineEnd < $layout->length ? $lineEnd + 1 : $lineEnd;
                $edits[]   = TextEdit::delete(new Span($lineStart, $deleteEnd));
                continue;
            }

            $edits[] = TextEdit::delete($node->span);
        }

        return $edits;
    }

    /**
     * @param list<Trivia> $trivia
     */
    private function hasLeadingComment(SourceLayout $layout, array $trivia, Node $node): bool
    {
        $lineStart = $layout->lineStart($node->span->start);
        $low       = 0;
        $high      = count($trivia) - 1;
        $latest    = null;

        while ($low <= $high) {
            $middle = ($low + $high) >> 1;

            if ($trivia[$middle]->span->end <= $lineStart) {
                $latest = $middle;
                $low    = $middle + 1;
                continue;
            }

            $high = $middle - 1;
        }

        if ($latest === null) {
            return false;
        }

        $comment = $trivia[$latest];

        if (! $layout->isStandalone($comment->span->start)) {
            return false;
        }

        $between = substr($layout->contents, $comment->span->end, $lineStart - $comment->span->end);

        return trim($between) === '' && substr_count($between, "\n") === 1;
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
