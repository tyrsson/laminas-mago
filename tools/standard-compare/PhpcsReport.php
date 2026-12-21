<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tools\StandardCompare;

use RuntimeException;

use function array_values;
use function file_get_contents;
use function is_array;
use function is_string;
use function json_decode;
use function preg_replace;
use function str_replace;
use function trim;

use const JSON_THROW_ON_ERROR;

final class PhpcsReport
{
    /**
     * @param list<PhpcsFinding> $findings
     * @param array{errors: int, warnings: int, fixable: int} $totals
     */
    private function __construct(
        public readonly array $findings,
        public readonly array $totals,
    ) {}

    public static function fromFile(string $path): self
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException('Unable to read PHPCS report: ' . $path);
        }

        return self::fromJson($contents);
    }

    public static function fromJson(string $json): self
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded) || ! isset($decoded['files'], $decoded['totals']) || ! is_array($decoded['files'])) {
            throw new RuntimeException('Unexpected PHPCS JSON report structure.');
        }

        $findings = [];

        foreach ($decoded['files'] as $file => $info) {
            if (! is_array($info) || ! isset($info['messages']) || ! is_array($info['messages'])) {
                continue;
            }

            $normalizedFile = self::normalizePath((string) $file);

            foreach ($info['messages'] as $message) {
                if (! is_array($message)) {
                    continue;
                }

                $source = $message['source'] ?? '';

                if (! is_string($source)) {
                    continue;
                }

                $findings[] = new PhpcsFinding(
                    file: $normalizedFile,
                    line: (int) ($message['line'] ?? 0),
                    column: (int) ($message['column'] ?? 0),
                    source: $source,
                    message: (string) ($message['message'] ?? ''),
                    type: (string) ($message['type'] ?? ''),
                    fixable: (bool) ($message['fixable'] ?? false),
                );
            }
        }

        $totals = $decoded['totals'];

        return new self(
            findings: array_values($findings),
            totals: [
                'errors'   => (int) ($totals['errors'] ?? 0),
                'warnings' => (int) ($totals['warnings'] ?? 0),
                'fixable'  => (int) ($totals['fixable'] ?? 0),
            ],
        );
    }

    public static function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));

        return (string) preg_replace('#^\./#', '', $path);
    }

    /**
     * @return array<string, list<PhpcsFinding>>
     */
    public function byFile(): array
    {
        $grouped = [];

        foreach ($this->findings as $finding) {
            $grouped[$finding->file][] = $finding;
        }

        return $grouped;
    }
}
