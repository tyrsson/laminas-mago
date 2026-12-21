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
use function str_repeat;
use function strlen;
use function strpos;
use function strrpos;
use function substr;
use function trim;

final class SingleTraitUseRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/single-trait-use',
            name: 'Single trait use',
            description: 'Requires each imported trait to have its own use statement.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::TraitUse],
        );
    }

    public function lint(LintContext $context): void
    {
        $keyword       = null;
        $specification = null;

        /** @var list<Node> $identifiers */
        $identifiers = [];

        foreach ($context->file->getChildren($context->node) as $child) {
            if ($child->kind === NodeKind::Keyword && $keyword === null) {
                $keyword = $child;
            }

            if ($child->kind === NodeKind::TraitUseSpecification) {
                $specification = $child;
            }

            if ($child->kind === NodeKind::Identifier) {
                $identifiers[] = $child;
            }
        }

        if (! $keyword instanceof Node || count($identifiers) < 2 || ! $this->isPlainUse($context, $specification)) {
            return;
        }

        $contents      = $context->file->contents;
        $firstGapStart = $identifiers[0]->span->end;
        $firstGapEnd   = $identifiers[1]->span->start;
        $firstGap      = substr($contents, $firstGapStart, $firstGapEnd - $firstGapStart);
        $commaOffset   = strpos($firstGap, ',');

        if ($commaOffset === false) {
            return;
        }

        $commaStart = $firstGapStart + $commaOffset;

        $issue = Issue::new(
            'Each imported trait must have its own "use" import statement',
            new Span($commaStart, $commaStart + 1),
        )->withHelp('Split the traits into separate use statements.');

        $edits = $this->buildEdits($context, $keyword, $identifiers);

        if ($edits !== null) {
            foreach ($edits as $edit) {
                $issue = $issue->withEdit($edit);
            }
        }

        $context->report($issue);
    }

    private function isPlainUse(LintContext $context, Node|null $specification): bool
    {
        if (! $specification instanceof Node) {
            return false;
        }

        foreach ($context->file->getChildren($specification) as $child) {
            if ($child->kind === NodeKind::TraitUseConcreteSpecification) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<Node> $identifiers
     * @return list<TextEdit>|null
     */
    private function buildEdits(LintContext $context, Node $keyword, array $identifiers): array|null
    {
        $contents   = $context->file->contents;
        $lineStart  = strrpos(substr($contents, 0, $keyword->span->start), "\n");
        $linePrefix = $lineStart === false
            ? substr($contents, 0, $keyword->span->start)
            : substr($contents, $lineStart + 1, $keyword->span->start - $lineStart - 1);
        $padding = str_repeat(' ', strlen($linePrefix));

        $edits = [];
        $count = count($identifiers);

        for ($index = 0; $index < ($count - 1); $index++) {
            $gapStart = $identifiers[$index]->span->end;
            $gapEnd   = $identifiers[$index + 1]->span->start;
            $gap      = substr($contents, $gapStart, $gapEnd - $gapStart);
            $commaPos = strpos($gap, ',');

            if ($commaPos === false) {
                return null;
            }

            $before = substr($gap, 0, $commaPos);
            $after  = substr($gap, $commaPos + 1);

            if (trim($before) !== '' || trim($after) !== '') {
                return null;
            }

            $edits[] = TextEdit::replace(
                new Span($gapStart + $commaPos, $gapEnd),
                ';' . "\n" . $padding . 'use ',
            );
        }

        return $edits;
    }
}
