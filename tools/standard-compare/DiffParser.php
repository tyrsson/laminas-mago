<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tools\StandardCompare;

use function count;
use function explode;
use function preg_match;
use function preg_split;
use function str_ends_with;
use function str_replace;
use function str_starts_with;
use function stripcslashes;
use function substr;
use function trim;

final class DiffLine
{
    public function __construct(
        public readonly string $type,
        public readonly string $content,
        public readonly ?int $oldLine,
        public readonly ?int $newLine,
    ) {
    }
}

final class DiffHunk
{
    /**
     * @param list<DiffLine> $lines
     */
    public function __construct(
        public readonly int $oldStart,
        public readonly int $oldCount,
        public readonly int $newStart,
        public readonly int $newCount,
        public readonly array $lines,
    ) {
    }

    public function touchesLines(array $lineNumbers): bool
    {
        foreach ($this->lines as $line) {
            if ($line->newLine !== null && isset($lineNumbers[$line->newLine])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<int>
     */
    public function newLines(): array
    {
        $lines = [];

        foreach ($this->lines as $line) {
            if ($line->newLine !== null) {
                $lines[] = $line->newLine;
            }
        }

        return $lines;
    }
}

final class DiffFile
{
    /**
     * @param list<DiffHunk> $hunks
     */
    public function __construct(
        public readonly string $path,
        public readonly array $hunks,
    ) {
    }

    /**
     * @return array<int, true>
     */
    public function findingLineMap(array $lineNumbers): array
    {
        $map = [];

        foreach ($this->hunks as $hunk) {
            foreach ($hunk->lines as $line) {
                if ($line->newLine !== null && isset($lineNumbers[$line->newLine])) {
                    $map[$line->newLine] = true;
                }
            }
        }

        return $map;
    }
}

final class DiffParser
{
    /**
     * @return array<string, DiffFile>
     */
    public static function parse(string $diff): array
    {
        $lines = preg_split('/\r\n|\n|\r/', $diff) ?: [];
        $files = [];
        $path  = null;
        $hunks = [];
        $hunk  = null;

        foreach ($lines as $line) {
            if (str_starts_with($line, 'diff --git ')) {
                if ($path !== null) {
                    if ($hunk !== null) {
                        $hunks[] = self::makeHunk($hunk);
                        $hunk    = null;
                    }

                    $files[$path] = new DiffFile($path, $hunks);
                }

                $path  = null;
                $hunks = [];
                $hunk  = null;
                continue;
            }

            if (str_starts_with($line, '+++ ')) {
                $candidate = trim(substr($line, 4));

                if ($candidate !== '/dev/null') {
                    $path = self::normalizeDiffPath($candidate);
                }

                continue;
            }

            if (preg_match('/^@@ -(\d+)(?:,(\d+))? \+(\d+)(?:,(\d+))? @@/', $line, $matches) === 1) {
                if ($hunk !== null) {
                    $hunks[] = self::makeHunk($hunk);
                }

                $oldStart = (int) $matches[1];
                $oldCount = isset($matches[2]) && $matches[2] !== '' ? (int) $matches[2] : 1;
                $newStart = (int) $matches[3];
                $newCount = isset($matches[4]) && $matches[4] !== '' ? (int) $matches[4] : 1;

                $hunk = [
                    'oldStart' => $oldStart,
                    'oldCount' => $oldCount,
                    'newStart' => $newStart,
                    'newCount' => $newCount,
                    'lines'    => [],
                    'oldLine'  => $oldStart,
                    'newLine'  => $newStart,
                ];
                continue;
            }

            if ($hunk === null) {
                continue;
            }

            if (str_starts_with($line, '\\')) {
                continue;
            }

            $type = $line[0] ?? ' ';

            if ($type === '+') {
                $hunk['lines'][] = new DiffLine('+', substr($line, 1), null, $hunk['newLine']);
                $hunk['newLine']++;
                continue;
            }

            if ($type === '-') {
                $hunk['lines'][] = new DiffLine('-', substr($line, 1), $hunk['oldLine'], null);
                $hunk['oldLine']++;
                continue;
            }

            if ($type === ' ') {
                $hunk['lines'][] = new DiffLine(' ', substr($line, 1), $hunk['oldLine'], $hunk['newLine']);
                $hunk['oldLine']++;
                $hunk['newLine']++;
                continue;
            }
        }

        if ($path !== null) {
            if ($hunk !== null) {
                $hunks[] = self::makeHunk($hunk);
            }

            $files[$path] = new DiffFile($path, $hunks);
        }

        return $files;
    }

    /**
     * @param array{oldStart: int, oldCount: int, newStart: int, newCount: int, lines: list<DiffLine>} $hunk
     */
    private static function makeHunk(array $hunk): DiffHunk
    {
        return new DiffHunk(
            oldStart: $hunk['oldStart'],
            oldCount: $hunk['oldCount'],
            newStart: $hunk['newStart'],
            newCount: $hunk['newCount'],
            lines: $hunk['lines'],
        );
    }

    /**
     * @return array<string, array{added: int, deleted: int}>
     */
    public static function parseNumstat(string $output): array
    {
        $stats = [];

        foreach (preg_split('/\r\n|\n|\r/', $output) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }

            $parts = explode("\t", $line);

            if (count($parts) < 3) {
                continue;
            }

            $added   = $parts[0] === '-' ? 0 : (int) $parts[0];
            $deleted = $parts[1] === '-' ? 0 : (int) $parts[1];
            $path    = self::normalizeDiffPath($parts[2]);

            $stats[$path] = ['added' => $added, 'deleted' => $deleted];
        }

        return $stats;
    }

    public static function normalizeDiffPath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));

        if (str_starts_with($path, 'b/') || str_starts_with($path, 'a/')) {
            $path = substr($path, 2);
        }

        if (str_starts_with($path, '"') && str_ends_with($path, '"')) {
            $path = stripcslashes(substr($path, 1, -1));
        }

        return $path;
    }
}
