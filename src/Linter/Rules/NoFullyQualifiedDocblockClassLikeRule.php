<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Laminas\MagoExtension\Linter\DocblockFqcnScanner;
use Laminas\MagoExtension\Linter\Source;
use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Mago\Sdk\Syntax\TriviaKind;

use function array_values;
use function count;
use function ltrim;
use function min;
use function preg_match;
use function str_contains;
use function str_ends_with;
use function str_starts_with;
use function strcasecmp;
use function strlen;
use function strpos;
use function strrpos;
use function strtolower;
use function substr;
use function trim;
use function usort;

final class NoFullyQualifiedDocblockClassLikeRule implements Rule
{
    private readonly DocblockFqcnScanner $scanner;

    public function __construct()
    {
        $this->scanner = new DocblockFqcnScanner();
    }

    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/no-fully-qualified-docblock-class-like',
            name: 'No fully qualified docblock class-like',
            description: 'Disallows fully qualified class-like references in docblock annotations.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    public function lint(LintContext $context): void
    {
        $file      = $context->file;
        $trivia    = $file->getTrivia();
        $docblocks = [];

        foreach ($trivia as $item) {
            if ($item->kind === TriviaKind::DocBlockComment) {
                $docblocks[] = $item;
            }
        }

        if ($docblocks === []) {
            return;
        }

        $source         = new Source($file->contents);
        $fileContext    = $this->fileContext($context);
        $contexts       = $fileContext['contexts'];
        $definedClasses = $fileContext['definedClasses'];

        if ($contexts === []) {
            return;
        }

        $issues = [];

        foreach ($docblocks as $docblock) {
            $contextIndex = $this->contextIndexAt($contexts, $docblock->span->start);

            if ($contextIndex === null) {
                continue;
            }

            $text       = substr($file->contents, $docblock->span->start, $docblock->span->length());
            $references = $this->scanner->scan($text, $docblock->span->start);

            if (! isset($contexts[$contextIndex])) {
                continue;
            }

            $namespaceContext = $contexts[$contextIndex];

            foreach ($references as $reference) {
                $this->checkReference(
                    $file,
                    $namespaceContext,
                    $contextIndex,
                    $definedClasses,
                    $reference,
                    $issues,
                );
            }

            $contexts[$contextIndex] = $namespaceContext;
        }

        foreach ($contexts as $contextIndex => $namespaceContext) {
            if ($namespaceContext['newImports'] === []) {
                continue;
            }

            $importEdit = $this->importInsertionEdit($file, $source, $namespaceContext);

            if ($importEdit === null) {
                continue;
            }

            foreach ($issues as $issueIndex => $issue) {
                if ($issue['context'] !== $contextIndex || ! $issue['fixable']) {
                    continue;
                }

                $issues[$issueIndex]['edits'][] = $importEdit;
                break;
            }
        }

        foreach ($issues as $issue) {
            $report = Issue::new($issue['message'], $issue['span'])->withHelp($issue['help']);

            foreach ($issue['edits'] as $edit) {
                $report = $report->withEdit($edit);
            }

            $context->report($report);
        }
    }

    /**
     * @return array{
     *     contexts: array<int, array{
     *         name: string,
     *         start: int,
     *         end: int,
     *         node: ?Node,
     *         imports: array<string, string>,
     *         references: array<string, string>,
     *         classUseNodes: list<Node>,
     *         allUseNodes: list<Node>,
     *         codeIdentifiers: array<string, true>,
     *         newImports: array<string, string>,
     *         newImportReferences: array<string, string>
     *     }>,
     *     definedClasses: array<string, list<array{canonical: string, context: int}>>
     * }
     */
    private function fileContext(LintContext $context): array
    {
        $file           = $context->file;
        $namespaceNodes = $file->getNodes(NodeKind::Namespace_);
        $contexts       = [];
        $namespaceNames = [];

        if ($namespaceNodes === []) {
            $contexts[0] = $this->newNamespaceContext('', 0, strlen($file->contents), null);
        } else {
            foreach ($namespaceNodes as $index => $namespaceNode) {
                $name     = '';
                $nameSpan = null;

                foreach ($file->getChildren($namespaceNode) as $child) {
                    if ($child->kind !== NodeKind::Identifier && $child->kind !== NodeKind::QualifiedIdentifier) {
                        continue;
                    }

                    $name     = ltrim($file->getText($child), '\\');
                    $nameSpan = $child->span;
                    break;
                }

                if ($nameSpan !== null) {
                    $namespaceNames[] = $nameSpan;
                }

                $contexts[$index] = $this->newNamespaceContext(
                    $name,
                    $namespaceNode->span->start,
                    $namespaceNode->span->end,
                    $namespaceNode,
                );
            }
        }

        $useRanges = [];
        $useNodes  = $file->getNodes(NodeKind::Use);

        foreach ($useNodes as $useNode) {
            $contextIndex = $this->contextIndexAt($contexts, $useNode->span->start);

            if ($contextIndex === null) {
                continue;
            }

            $useRanges[]                              = $useNode->span;
            $contexts[$contextIndex]['allUseNodes'][] = $useNode;
            $parsed                                   = $this->parseUse($file, $useNode);

            if (! $parsed['isClassUse']) {
                continue;
            }

            $contexts[$contextIndex]['classUseNodes'][] = $useNode;

            foreach ($parsed['items'] as $item) {
                $lowerCanonical = strtolower($item['canonical']);
                $lowerReference = strtolower($item['reference']);

                $contexts[$contextIndex]['imports'][$lowerCanonical]    = $item['reference'];
                $contexts[$contextIndex]['references'][$lowerReference] = $item['canonical'];
            }
        }

        foreach ($contexts as $index => $namespaceContext) {
            usort(
                $contexts[$index]['classUseNodes'],
                static fn(Node $first, Node $second): int => $first->span->start <=> $second->span->start,
            );
            usort(
                $contexts[$index]['allUseNodes'],
                static fn(Node $first, Node $second): int => $first->span->start <=> $second->span->start,
            );
        }

        $definedClasses = [];

        foreach ([NodeKind::Class_, NodeKind::Interface, NodeKind::Trait, NodeKind::Enum] as $kind) {
            foreach ($file->getNodes($kind) as $classNode) {
                $identifier = null;

                foreach ($file->getChildren($classNode) as $child) {
                    if ($child->kind === NodeKind::LocalIdentifier) {
                        $identifier = $child;
                        break;
                    }
                }

                if ($identifier === null) {
                    continue;
                }

                $contextIndex = $this->contextIndexAt($contexts, $classNode->span->start);

                if ($contextIndex === null) {
                    continue;
                }

                $shortName = $file->getText($identifier);
                $namespace = $contexts[$contextIndex]['name'];
                $canonical = $namespace === '' ? $shortName : $namespace . '\\' . $shortName;

                $definedClasses[strtolower($shortName)][] = [
                    'canonical' => $canonical,
                    'context'   => $contextIndex,
                ];
            }
        }

        foreach ($file->getNodes() as $node) {
            if (
                $node->kind !== NodeKind::Identifier
                && $node->kind !== NodeKind::QualifiedIdentifier
                && $node->kind !== NodeKind::LocalIdentifier
            ) {
                continue;
            }

            $text = $file->getText($node);

            if (
                $text === ''
                || str_contains($text, '\\')
                || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $text) !== 1
                || $this->spanInRanges($node->span, $useRanges)
                || $this->spanInRanges($node->span, $namespaceNames)
            ) {
                continue;
            }

            $contextIndex = $this->contextIndexAt($contexts, $node->span->start);

            if ($contextIndex === null) {
                continue;
            }

            $contexts[$contextIndex]['codeIdentifiers'][strtolower($text)] = true;
        }

        return [
            'contexts'       => $contexts,
            'definedClasses' => $definedClasses,
        ];
    }

    /**
     * @return array{
     *     name: string,
     *     start: int,
     *     end: int,
     *     node: ?Node,
     *     imports: array<string, string>,
     *     references: array<string, string>,
     *     classUseNodes: list<Node>,
     *     allUseNodes: list<Node>,
     *     codeIdentifiers: array<string, true>,
     *     newImports: array<string, string>,
     *     newImportReferences: array<string, string>
     * }
     */
    private function newNamespaceContext(string $name, int $start, int $end, ?Node $node): array
    {
        return [
            'name'                => $name,
            'start'               => $start,
            'end'                 => $end,
            'node'                => $node,
            'imports'             => [],
            'references'          => [],
            'classUseNodes'       => [],
            'allUseNodes'         => [],
            'codeIdentifiers'     => [],
            'newImports'          => [],
            'newImportReferences' => [],
        ];
    }

    /**
     * @param array<int, array{name: string, start: int, end: int, node: ?Node, imports: array<string, string>, references: array<string, string>, classUseNodes: list<Node>, allUseNodes: list<Node>, codeIdentifiers: array<string, true>, newImports: array<string, string>, newImportReferences: array<string, string>}> $contexts
     */
    private function contextIndexAt(array $contexts, int $offset): ?int
    {
        if (count($contexts) === 1 && $contexts[0]['node'] === null) {
            return 0;
        }

        foreach ($contexts as $index => $namespaceContext) {
            if ($offset >= $namespaceContext['start'] && $offset < $namespaceContext['end']) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @return array{items: list<array{canonical: string, reference: string}>, isClassUse: bool}
     */
    private function parseUse(SourceFile $file, Node $useNode): array
    {
        $useItems = null;

        foreach ($file->getChildren($useNode) as $child) {
            if ($child->kind === NodeKind::UseItems) {
                $useItems = $child;
                break;
            }
        }

        if ($useItems === null) {
            return ['items' => [], 'isClassUse' => false];
        }

        foreach ($file->getChildren($useItems) as $list) {
            if ($list->kind === NodeKind::UseItemSequence) {
                return [
                    'items'      => $this->useItems($file, $list, ''),
                    'isClassUse' => true,
                ];
            }

            if ($list->kind === NodeKind::TypedUseItemSequence) {
                return ['items' => [], 'isClassUse' => false];
            }

            if ($list->kind !== NodeKind::MixedUseItemList && $list->kind !== NodeKind::TypedUseItemList) {
                continue;
            }

            $prefix = '';

            foreach ($file->getChildren($list) as $child) {
                if ($child->kind === NodeKind::Identifier || $child->kind === NodeKind::QualifiedIdentifier) {
                    $prefix = ltrim($file->getText($child), '\\');
                    break;
                }
            }

            return [
                'items'      => $this->useItems($file, $list, $prefix),
                'isClassUse' => true,
            ];
        }

        return ['items' => [], 'isClassUse' => false];
    }

    /**
     * @return list<array{canonical: string, reference: string}>
     */
    private function useItems(SourceFile $file, Node $list, string $prefix): array
    {
        $items = [];

        foreach ($file->getDescendants($list, NodeKind::UseItem) as $item) {
            $parent = $file->getParent($item);

            if ($parent instanceof Node && $this->hasNonClassUseType($file, $parent)) {
                continue;
            }

            if ($this->hasNonClassUseType($file, $item)) {
                continue;
            }

            $name  = null;
            $alias = null;

            foreach ($file->getChildren($item) as $child) {
                if (
                    $name === null
                    && (
                        $child->kind === NodeKind::Identifier
                        || $child->kind === NodeKind::QualifiedIdentifier
                        || $child->kind === NodeKind::LocalIdentifier
                    )
                ) {
                    $name = ltrim($file->getText($child), '\\');
                }

                if ($child->kind === NodeKind::UseItemAlias) {
                    foreach ($file->getDescendants($child, NodeKind::LocalIdentifier) as $aliasNode) {
                        $alias = $file->getText($aliasNode);
                        break;
                    }
                }
            }

            if ($name === null) {
                continue;
            }

            $canonical = $prefix === '' ? $name : $prefix . '\\' . $name;
            $lastSlash = strrpos($canonical, '\\');
            $shortName = $lastSlash === false ? $canonical : substr($canonical, $lastSlash + 1);

            $items[] = [
                'canonical' => $canonical,
                'reference' => $alias ?? $shortName,
            ];
        }

        return $items;
    }

    private function hasNonClassUseType(SourceFile $file, Node $node): bool
    {
        foreach ($file->getChildren($node) as $child) {
            if ($child->kind !== NodeKind::UseType) {
                continue;
            }

            $type = strtolower(trim($file->getText($child)));

            if ($type === 'function' || $type === 'const') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<Span> $ranges
     */
    private function spanInRanges(Span $span, array $ranges): bool
    {
        foreach ($ranges as $range) {
            if ($span->start >= $range->start && $span->end <= $range->end) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array{name: string, start: int, end: int, node: ?Node, imports: array<string, string>, references: array<string, string>, classUseNodes: list<Node>, allUseNodes: list<Node>, codeIdentifiers: array<string, true>, newImports: array<string, string>, newImportReferences: array<string, string>} $namespaceContext
     * @param array<string, list<array{canonical: string, context: int}>> $definedClasses
     * @param array{start: int, end: int, name: string} $reference
     * @param list<array{message: string, span: Span, help: string, edits: list<TextEdit>, context: int, fixable: bool}> $issues
     */
    private function checkReference(
        SourceFile $file,
        array &$namespaceContext,
        int $contextIndex,
        array $definedClasses,
        array $reference,
        array &$issues,
    ): void {
        $canonical      = $reference['name'];
        $lowerCanonical = strtolower($canonical);
        $lastSlash      = strrpos($canonical, '\\');
        $shortName      = $lastSlash === false ? $canonical : substr($canonical, $lastSlash + 1);
        $lowerShort     = strtolower($shortName);
        $raw            = substr($file->contents, $reference['start'], $reference['end'] - $reference['start']);
        $span           = new Span($reference['start'], $reference['end']);

        if (isset($namespaceContext['imports'][$lowerCanonical])) {
            $replacement = $namespaceContext['imports'][$lowerCanonical];

            $issues[] = [
                'message' => 'Class ' . $raw . ' should not be referenced via a fully qualified name.',
                'span'    => $span,
                'help'    => 'Replace ' . $raw . ' with imported name ' . $replacement . '.',
                'edits'   => [TextEdit::replace($span, $replacement)],
                'context' => $contextIndex,
                'fixable' => true,
            ];

            return;
        }

        if (isset($namespaceContext['references'][$lowerShort])) {
            return;
        }

        if (isset($definedClasses[$lowerShort])) {
            $sameContext = false;

            foreach ($definedClasses[$lowerShort] as $defined) {
                if ($defined['context'] !== $contextIndex || strcasecmp($defined['canonical'], $canonical) !== 0) {
                    return;
                }

                $sameContext = true;
            }

            if (! $sameContext) {
                return;
            }

            $issues[] = [
                'message' => 'Class ' . $raw . ' should not be referenced via a fully qualified name.',
                'span'    => $span,
                'help'    => 'Replace ' . $raw . ' with ' . $shortName . '.',
                'edits'   => [TextEdit::replace($span, $shortName)],
                'context' => $contextIndex,
                'fixable' => true,
            ];

            return;
        }

        $namespace        = $namespaceContext['name'];
        $currentCanonical = $namespace === '' ? $shortName : $namespace . '\\' . $shortName;

        if ($namespace === '' && ! str_contains($canonical, '\\')) {
            $issues[] = [
                'message' => 'Class ' . $raw . ' should not be referenced via a fully qualified name.',
                'span'    => $span,
                'help'    => 'Remove the leading backslash from ' . $raw . '.',
                'edits'   => [TextEdit::replace($span, $shortName)],
                'context' => $contextIndex,
                'fixable' => true,
            ];

            return;
        }

        if (strcasecmp($canonical, $currentCanonical) === 0) {
            $issues[] = [
                'message' => 'Class ' . $raw . ' should not be referenced via a fully qualified name.',
                'span'    => $span,
                'help'    => 'Use the short class name ' . $shortName . '.',
                'edits'   => [TextEdit::replace($span, $shortName)],
                'context' => $contextIndex,
                'fixable' => true,
            ];

            return;
        }

        if (isset($namespaceContext['codeIdentifiers'][$lowerShort])) {
            return;
        }

        if (isset($namespaceContext['newImportReferences'][$lowerShort])) {
            $plannedCanonical = $namespaceContext['newImportReferences'][$lowerShort];

            if (strcasecmp($plannedCanonical, $canonical) === 0) {
                $issues[] = [
                    'message' => 'Class ' . $raw . ' should not be referenced via a fully qualified name.',
                    'span'    => $span,
                    'help'    => 'Replace ' . $raw . ' with ' . $shortName . '.',
                    'edits'   => [TextEdit::replace($span, $shortName)],
                    'context' => $contextIndex,
                    'fixable' => true,
                ];

                return;
            }

            $issues[] = [
                'message' => 'Class ' . $raw . ' should not be referenced via a fully qualified name.',
                'span'    => $span,
                'help'    => 'Import the colliding classes with distinct aliases before shortening these references.',
                'edits'   => [],
                'context' => $contextIndex,
                'fixable' => false,
            ];

            return;
        }

        $help = 'Replace ' . $raw . ' with ' . $shortName . ' and add use ' . $canonical . ';.';

        $namespaceContext['newImports'][$lowerCanonical]      = $canonical;
        $namespaceContext['newImportReferences'][$lowerShort] = $canonical;

        $issues[] = [
            'message' =>
                'Class ' . $raw . ' should not be referenced via a fully qualified name, but via a use statement.',
            'span'    => $span,
            'help'    => $help,
            'edits'   => [TextEdit::replace($span, $shortName)],
            'context' => $contextIndex,
            'fixable' => true,
        ];
    }

    /**
     * @param array{name: string, start: int, end: int, node: ?Node, imports: array<string, string>, references: array<string, string>, classUseNodes: list<Node>, allUseNodes: list<Node>, codeIdentifiers: array<string, true>, newImports: array<string, string>, newImportReferences: array<string, string>} $namespaceContext
     */
    private function importInsertionEdit(
        SourceFile $file,
        Source $source,
        array $namespaceContext,
    ): ?TextEdit {
        $imports = array_values($namespaceContext['newImports']);
        usort($imports, static fn(string $first, string $second): int => strcasecmp($first, $second));

        $lines = '';

        foreach ($imports as $import) {
            $lines .= 'use ' . $import . ";\n";
        }

        if ($namespaceContext['classUseNodes'] !== []) {
            $lastNode = $namespaceContext['classUseNodes'][count($namespaceContext['classUseNodes']) - 1];
            $offset   = $this->lineEndIncludingNewline($source, $lastNode->span->end - 1);

            if ($offset > 0 && $source->contents[$offset - 1] !== "\n") {
                $lines = "\n" . $lines;
            }

            return TextEdit::insert($offset, $lines);
        }

        if ($namespaceContext['allUseNodes'] !== []) {
            $firstNode = $namespaceContext['allUseNodes'][0];
            $lineStart = $source->lineStart($firstNode->span->start);
            $prefix    = substr($source->contents, 0, $lineStart);
            $leading   = str_ends_with($prefix, "\n\n") || str_ends_with($prefix, "\r\n\r\n") ? '' : "\n";

            return TextEdit::insert($lineStart, $leading . $lines . "\n");
        }

        $anchorEnd = $this->headerAnchorEnd($file, $namespaceContext);

        if ($anchorEnd === null) {
            return null;
        }

        $anchor = $this->lineEndIncludingNewline($source, $anchorEnd - 1);
        $rest   = substr($source->contents, $anchor, 2);

        if ($rest === "\r\n" || str_starts_with($rest, "\n")) {
            $breakLength = $rest === "\r\n" ? 2 : 1;

            return TextEdit::insert($anchor + $breakLength, $lines . "\n");
        }

        return TextEdit::insert($anchor, "\n" . $lines . "\n");
    }

    /**
     * @param array{name: string, start: int, end: int, node: ?Node, imports: array<string, string>, references: array<string, string>, classUseNodes: list<Node>, allUseNodes: list<Node>, codeIdentifiers: array<string, true>, newImports: array<string, string>, newImportReferences: array<string, string>} $namespaceContext
     */
    private function headerAnchorEnd(SourceFile $file, array $namespaceContext): ?int
    {
        $namespaceNode = $namespaceContext['node'];

        if ($namespaceNode instanceof Node) {
            $semicolon  = strpos($file->contents, ';', $namespaceNode->span->start);
            $brace      = strpos($file->contents, '{', $namespaceNode->span->start);
            $candidates = [];

            if ($semicolon !== false && $semicolon < $namespaceNode->span->end) {
                $candidates[] = $semicolon;
            }

            if ($brace !== false && $brace < $namespaceNode->span->end) {
                $candidates[] = $brace;
            }

            if ($candidates === []) {
                return null;
            }

            return min($candidates) + 1;
        }

        foreach ($file->getNodes(NodeKind::Declare) as $declare) {
            $contextIndex = $this->contextIndexAt([$namespaceContext], $declare->span->start);

            if ($contextIndex !== null) {
                return $declare->span->end;
            }
        }

        foreach ([NodeKind::FullOpeningTag, NodeKind::OpeningTag] as $kind) {
            $nodes = $file->getNodes($kind);

            if ($nodes !== []) {
                return $nodes[0]->span->end;
            }
        }

        return null;
    }

    private function lineEndIncludingNewline(Source $source, int $offset): int
    {
        $lineEnd = $source->lineEnd($offset);

        return $lineEnd < $source->length ? $lineEnd + 1 : $lineEnd;
    }
}
