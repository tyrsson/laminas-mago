<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tools\StandardCompare;

use RuntimeException;

use function array_map;
use function count;
use function file_get_contents;
use function preg_match;
use function preg_match_all;
use function preg_split;
use function str_contains;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;
use function trim;

final class RuleMatrixRow
{
    /**
     * @param list<string> $rules
     */
    public function __construct(
        public readonly array $rules,
        public readonly string $equivalent,
        public readonly string $status,
        public readonly string $category,
    ) {
    }
}

final class RuleMatrix
{
    /**
     * @param list<RuleMatrixRow> $rows
     */
    private function __construct(
        private readonly array $rows,
    ) {
    }

    public static function fromFile(string $path): self
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException('Unable to read rule matrix: ' . $path);
        }

        return self::fromMarkdown($contents);
    }

    public static function fromMarkdown(string $markdown): self
    {
        $rows = [];

        foreach (preg_split('/\r\n|\n|\r/', $markdown) ?: [] as $line) {
            $line = trim($line);

            if (! str_starts_with($line, '|')) {
                continue;
            }

            $cells = self::splitCells($line);

            if (count($cells) < 3) {
                continue;
            }

            $rules = self::extractRuleReferences($cells[0]);

            if ($rules === []) {
                continue;
            }

            $equivalent = $cells[1];
            $status     = $cells[2];

            $rows[] = new RuleMatrixRow(
                rules: $rules,
                equivalent: $equivalent,
                status: $status,
                category: self::category($equivalent, $status),
            );
        }

        return new self($rows);
    }

    public function lookup(string $source): ?RuleMatrixRow
    {
        $best       = null;
        $bestLength = 0;

        foreach ($this->rows as $row) {
            foreach ($row->rules as $rule) {
                $matches = $source === $rule || str_starts_with($source, $rule . '.');

                if (! $matches || strlen($rule) <= $bestLength) {
                    continue;
                }

                $best       = $row;
                $bestLength = strlen($rule);
            }
        }

        return $best;
    }

    /**
     * @return list<string>
     */
    private static function splitCells(string $line): array
    {
        $body = trim($line, '|');
        $raw  = preg_split('/(?<!\\\\)\|/', $body) ?: [];

        return array_map(static fn(string $cell): string => trim($cell), $raw);
    }

    /**
     * @return list<string>
     */
    private static function extractRuleReferences(string $cell): array
    {
        $matches = [];

        if (preg_match_all('/`([^`]+)`/', $cell, $matches) < 1) {
            return [];
        }

        $rules = [];

        foreach ($matches[1] as $token) {
            if (preg_match('/^[A-Z][A-Za-z0-9]*(?:\.[A-Za-z0-9_]+)+$/', $token) === 1) {
                $rules[] = $token;
            }
        }

        return $rules;
    }

    private static function category(string $equivalent, string $status): string
    {
        $equivalentLower = strtolower($equivalent);
        $statusLower     = strtolower($status);

        if (str_contains($equivalentLower, 'extension rule') || str_contains($statusLower, 'repository extension')) {
            return 'extension';
        }

        if (str_contains($equivalentLower, 'formatter')) {
            return 'formatter';
        }

        if (str_contains($equivalentLower, 'analyzer')) {
            return 'analyzer';
        }

        if (trim($equivalent, ' `') === 'None' || str_contains($equivalentLower, 'gap')) {
            return 'gap';
        }

        return 'mago';
    }
}
