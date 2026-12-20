<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter;

use function array_pop;
use function array_shift;
use function array_slice;
use function count;
use function in_array;
use function ksort;
use function ltrim;
use function preg_match;
use function preg_split;
use function rtrim;
use function str_ends_with;
use function str_starts_with;
use function substr;
use function trim;
use function usort;

/**
 * Normalizes Laminas docblock annotation order and blank-line spacing.
 */
final class DocblockNormalizer
{
    /**
     * Annotation groups in required order. A trailing backslash marks a namespace prefix such as
     * `@ORM\`; plain PHPDoc tags such as `@param` are exact matches.
     *
     * @var list<list<string>>
     */
    private const array ANNOTATION_GROUPS = [
        ['@internal', '@deprecated'],
        ['@link', '@uses', '@see', '@copyright', '@license'],
        ['@ORM\\', '@ODM\\', '@PHPCR\\'],
        ['@param', '@return', '@throws'],
    ];

    /**
     * @return list<string>
     */
    public function contentLines(string $docblock): array
    {
        $body = substr($docblock, 3, -2);

        if ($body === '') {
            return [];
        }

        $raw = preg_split('/\r\n|\r|\n/', $body);

        if ($raw === false) {
            return [];
        }

        $lines = [];

        foreach ($raw as $line) {
            $line = trim($line);

            if (str_starts_with($line, '*')) {
                $line = substr($line, 1);

                if (str_starts_with($line, ' ')) {
                    $line = substr($line, 1);
                }
            }

            $lines[] = rtrim($line);
        }

        if (count($raw) > 1) {
            if ($lines[0] === '') {
                array_shift($lines);
            }

            if ($lines[count($lines) - 1] === '') {
                array_pop($lines);
            }
        }

        return $lines;
    }

    /**
     * @param list<string> $lines Normalized docblock content lines without leading `*`.
     * @return list<string>
     */
    public function normalize(array $lines): array
    {
        if (! $this->hasContent($lines)) {
            return $lines;
        }

        $lines           = $this->trimBlankLines($lines);
        $firstAnnotation = $this->firstAnnotationIndex($lines);

        if ($firstAnnotation === null) {
            return $lines;
        }

        $description          = $this->trimTrailingBlankLines(array_slice($lines, 0, $firstAnnotation));
        $annotationLines      = array_slice($lines, $firstAnnotation);
        $annotations          = $this->parseAnnotations($annotationLines);
        $normalizedAnnotation = $this->normalizeAnnotations($annotations);
        $result               = [];

        if ($description !== []) {
            foreach ($description as $line) {
                $result[] = $line;
            }

            $result[] = '';
        }

        foreach ($normalizedAnnotation as $line) {
            $result[] = $line;
        }

        return $result;
    }

    /**
     * @param list<string> $lines
     */
    public function render(array $lines, string $indent): string
    {
        $output = "/**\n";

        foreach ($lines as $line) {
            $output .= $indent . ($line === '' ? ' *' : ' * ' . $line) . "\n";
        }

        return $output . $indent . ' */';
    }

    /**
     * @param list<string> $lines
     */
    private function hasContent(array $lines): bool
    {
        foreach ($lines as $line) {
            if (trim($line) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $lines
     * @return list<string>
     */
    private function trimBlankLines(array $lines): array
    {
        $start = 0;
        $end   = count($lines);

        while ($start < $end && trim($lines[$start]) === '') {
            $start++;
        }

        while ($end > $start && trim($lines[$end - 1]) === '') {
            $end--;
        }

        return array_slice($lines, $start, $end - $start);
    }

    /**
     * @param list<string> $lines
     * @return list<string>
     */
    private function trimTrailingBlankLines(array $lines): array
    {
        $end = count($lines);

        while ($end > 0 && trim($lines[$end - 1]) === '') {
            $end--;
        }

        return array_slice($lines, 0, $end);
    }

    /**
     * @param list<string> $lines
     */
    private function firstAnnotationIndex(array $lines): ?int
    {
        foreach ($lines as $index => $line) {
            if ($this->annotationName($line) !== null) {
                return $index;
            }
        }

        return null;
    }

    private function annotationName(string $line): ?string
    {
        if ($line === '' || $line[0] !== '@') {
            return null;
        }

        $matches = [];

        if (preg_match('/^@[A-Za-z_\\\\][A-Za-z0-9_\\\\:-]*/', $line, $matches) !== 1) {
            return null;
        }

        return $matches[0];
    }

    /**
     * @param list<string> $lines
     * @return list<array{name: string, start: int, end: int, lines: list<string>}>
     */
    private function parseAnnotations(array $lines): array
    {
        $annotations = [];
        $count       = count($lines);
        $index       = 0;

        while ($index < $count) {
            $name = $this->annotationName($lines[$index]);

            if ($name === null) {
                $index++;
                continue;
            }

            $start = $index;
            $end   = $index;
            $index++;

            while ($index < $count && $this->annotationName($lines[$index]) === null) {
                if (trim($lines[$index]) !== '') {
                    $end = $index;
                }

                $index++;
            }

            $annotationLines = array_slice($lines, $start, $end - $start + 1);
            $annotations[]   = [
                'name'  => $name,
                'start' => $start,
                'end'   => $end,
                'lines' => $annotationLines,
            ];
        }

        return $annotations;
    }

    /**
     * @param list<array{name: string, start: int, end: int, lines: list<string>}> $annotations
     * @return list<string>
     */
    private function normalizeAnnotations(array $annotations): array
    {
        $groups    = [];
        $undefined = [];

        foreach ($annotations as $index => $annotation) {
            $entry = ['index' => $index, 'order' => 0];

            foreach (self::ANNOTATION_GROUPS as $groupIndex => $tags) {
                foreach ($tags as $order => $tag) {
                    if (! $this->matches($tag, $annotation['name'])) {
                        continue;
                    }

                    $entry['order']        = $order;
                    $groups[$groupIndex][] = $entry;
                    continue 3;
                }
            }

            $undefined[] = $entry;
        }

        ksort($groups);

        foreach ($groups as &$entries) {
            usort(
                $entries,
                static fn(array $first, array $second): int => (
                    $first['order'] <=> $second['order']
                    ?: $first['index'] <=> $second['index']
                ),
            );
        }

        unset($entries);

        $expectedGroups = [];

        foreach ($groups as $entries) {
            $group = [];

            foreach ($entries as $entry) {
                $group[] = $entry['index'];
            }

            $expectedGroups[] = $group;
        }

        if ($undefined !== []) {
            $group = [];

            foreach ($undefined as $entry) {
                $group[] = $entry['index'];
            }

            $expectedGroups[] = $group;
        }

        $expectedOrder = [];

        foreach ($expectedGroups as $group) {
            foreach ($group as $index) {
                $expectedOrder[] = $index;
            }
        }

        $actualOrder = [];

        foreach ($annotations as $index => $annotation) {
            $actualOrder[] = $index;
        }

        $reconstruct = $expectedOrder !== $actualOrder;

        if (! $reconstruct) {
            $groupOf = [];

            foreach ($expectedGroups as $groupPosition => $group) {
                foreach ($group as $index) {
                    $groupOf[$index] = $groupPosition;
                }
            }

            foreach ($annotations as $index => $annotation) {
                if ($index === 0) {
                    continue;
                }

                $previous = $annotations[$index - 1];
                $gap      = $annotation['start'] - $previous['end'] - 1;
                $same     = $groupOf[$index] === $groupOf[$index - 1];

                if ($same && $gap !== 0) {
                    $reconstruct = true;
                    break;
                }

                if (! $same && $gap === 0) {
                    $reconstruct = true;
                    break;
                }
            }
        }

        return $this->renderAnnotations($expectedGroups, $annotations, $reconstruct);
    }

    /**
     * @param list<list<int>>                                                       $expectedGroups
     * @param list<array{name: string, start: int, end: int, lines: list<string>}> $annotations
     * @return list<string>
     */
    private function renderAnnotations(array $expectedGroups, array $annotations, bool $reconstruct): array
    {
        $result     = [];
        $firstGroup = true;

        foreach ($expectedGroups as $group) {
            if (! $firstGroup) {
                $result[] = '';
            }

            $firstGroup = false;

            foreach ($group as $index) {
                $lines = $annotations[$index]['lines'];

                if ($reconstruct) {
                    $lines[0] = ltrim($lines[0]);
                }

                foreach ($lines as $line) {
                    $result[] = $line;
                }
            }
        }

        return $result;
    }

    private function matches(string $groupTag, string $annotationName): bool
    {
        if ($annotationName === $groupTag) {
            return true;
        }

        if (str_ends_with($groupTag, '*')) {
            return str_starts_with($annotationName, substr($groupTag, 0, -1));
        }

        if (! in_array(substr($groupTag, -1), ['\\', '-', ':'], true)) {
            return false;
        }

        return str_starts_with($annotationName, $groupTag);
    }
}
