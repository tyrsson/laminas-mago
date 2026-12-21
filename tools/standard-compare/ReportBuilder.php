<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tools\StandardCompare;

use function array_keys;
use function count;
use function max;
use function strcmp;
use function usort;

final class ReportBuilder
{
    public function __construct(
        private readonly RuleMatrix $matrix,
    ) {}

    /**
     * @param array<string, DiffFile> $diff
     * @param array<string, array{added: int, deleted: int}> $numstat
     * @param array<string, array{added: int, deleted: int}> $whitespaceIgnoredNumstat
     * @param array<string, scalar> $meta
     * @return array<string, mixed>
     */
    public function build(
        PhpcsReport $baseline,
        PhpcsReport $post,
        array $diff,
        array $numstat,
        array $whitespaceIgnoredNumstat,
        array $meta,
    ): array {
        $postByFile     = $post->byFile();
        $baselineByFile = $baseline->byFile();
        $postSources    = $this->sourceSummaries($baseline, $post);
        $categories     = [];

        foreach ($postSources as $source) {
            $categories[$source['category']] = ($categories[$source['category']] ?? 0) + $source['count'];
        }

        $totalAdded         = 0;
        $totalDeleted       = 0;
        $substantiveAdded   = 0;
        $substantiveDeleted = 0;
        $totalHunks         = 0;
        $signalHunks        = 0;
        $files              = [];
        $signalFiles        = [];
        $noiseFiles         = [];

        foreach ($diff as $path => $diffFile) {
            $findings     = $postByFile[$path] ?? [];
            $findingLines = $this->lineMap($findings);
            $fileSignal   = [];
            $fileNoise    = 0;

            foreach ($diffFile->hunks as $hunk) {
                $totalHunks++;

                if ($hunk->touchesLines($findingLines)) {
                    $signalHunks++;
                    $fileSignal[] = $hunk;
                    continue;
                }

                $fileNoise++;
            }

            $stats   = $numstat[$path] ?? ['added' => 0, 'deleted' => 0];
            $ignored = $whitespaceIgnoredNumstat[$path] ?? ['added' => 0, 'deleted' => 0];

            $added              = $stats['added'];
            $deleted            = $stats['deleted'];
            $substantiveAdded   += $ignored['added'];
            $substantiveDeleted += $ignored['deleted'];
            $totalAdded         += $added;
            $totalDeleted       += $deleted;

            $touchedLines      = $this->touchedFindingLines($fileSignal, $findingLines);
            $unchangedFindings = [];

            foreach ($findings as $finding) {
                if (! isset($touchedLines[$finding->line])) {
                    $unchangedFindings[] = $finding;
                }
            }

            $row = [
                'path'               => $path,
                'findings'           => $findings,
                'findingsCount'      => count($findings),
                'added'              => $added,
                'deleted'            => $deleted,
                'substantiveAdded'   => $ignored['added'],
                'substantiveDeleted' => $ignored['deleted'],
                'whitespaceChurn'    => max(0, $added + $deleted - ($ignored['added'] + $ignored['deleted'])),
                'signalHunks'        => count($fileSignal),
                'noiseHunks'         => $fileNoise,
                'hunksTotal'         => count($diffFile->hunks),
            ];

            $files[] = $row;

            if ($findings !== []) {
                $signalFiles[] = [
                    'path'              => $path,
                    'findings'          => $findings,
                    'signalHunks'       => $fileSignal,
                    'findingLines'      => $findingLines,
                    'unchangedFindings' => $unchangedFindings,
                ];
            } else {
                $noiseFiles[] = $row;
            }
        }

        foreach (array_keys($postByFile) as $path) {
            if (isset($diff[$path])) {
                continue;
            }

            $findings = $postByFile[$path];
            $files[]  = [
                'path'               => $path,
                'findings'           => $findings,
                'findingsCount'      => count($findings),
                'added'              => 0,
                'deleted'            => 0,
                'substantiveAdded'   => 0,
                'substantiveDeleted' => 0,
                'whitespaceChurn'    => 0,
                'signalHunks'        => 0,
                'noiseHunks'         => 0,
                'hunksTotal'         => 0,
            ];
            $signalFiles[] = [
                'path'              => $path,
                'findings'          => $findings,
                'signalHunks'       => [],
                'findingLines'      => $this->lineMap($findings),
                'unchangedFindings' => $findings,
            ];
        }

        usort($files, static function (array $left, array $right): int {
            $byCount = $right['findingsCount'] <=> $left['findingsCount'];

            if ($byCount !== 0) {
                return $byCount;
            }

            return strcmp($left['path'], $right['path']);
        });

        usort($signalFiles, static function (array $left, array $right): int {
            $byCount = count($right['findings']) <=> count($left['findings']);

            if ($byCount !== 0) {
                return $byCount;
            }

            return strcmp($left['path'], $right['path']);
        });
        usort($noiseFiles, static fn(array $left, array $right): int => strcmp($left['path'], $right['path']));

        $totalChurn       = $totalAdded + $totalDeleted;
        $substantiveChurn = $substantiveAdded + $substantiveDeleted;
        $postErrors       = $post->totals['errors'] + $post->totals['warnings'];
        $baselineErrors   = $baseline->totals['errors'] + $baseline->totals['warnings'];

        return [
            'meta'        => $meta,
            'summary'     => [
                'baselineErrors'     => $baselineErrors,
                'baselineErrorsOnly' => $baseline->totals['errors'],
                'baselineWarnings'   => $baseline->totals['warnings'],
                'postErrors'         => $postErrors,
                'postErrorsOnly'     => $post->totals['errors'],
                'postWarnings'       => $post->totals['warnings'],
                'postFixable'        => $post->totals['fixable'],
                'netDeviation'       => $postErrors - $baselineErrors,
                'baselineFiles'      => count($baselineByFile),
                'postFiles'          => count($postByFile),
                'changedFiles'       => count($diff),
                'filesWithFindings'  => count($signalFiles),
                'noiseOnlyFiles'     => count($noiseFiles),
                'totalAdded'         => $totalAdded,
                'totalDeleted'       => $totalDeleted,
                'substantiveAdded'   => $substantiveAdded,
                'substantiveDeleted' => $substantiveDeleted,
                'whitespaceChurn'    => max(0, $totalChurn - $substantiveChurn),
                'totalChurn'         => $totalChurn,
                'substantiveChurn'   => $substantiveChurn,
                'totalHunks'         => $totalHunks,
                'signalHunks'        => $signalHunks,
                'noiseHunks'         => $totalHunks - $signalHunks,
            ],
            'sources'     => $postSources,
            'categories'  => $categories,
            'files'       => $files,
            'signalFiles' => $signalFiles,
            'noiseFiles'  => $noiseFiles,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sourceSummaries(PhpcsReport $baseline, PhpcsReport $post): array
    {
        $baselineCounts = [];

        foreach ($baseline->findings as $finding) {
            $baselineCounts[$finding->source] = ($baselineCounts[$finding->source] ?? 0) + 1;
        }

        $grouped = [];

        foreach ($post->findings as $finding) {
            $grouped[$finding->source][] = $finding;
        }

        $summaries = [];

        foreach ($grouped as $source => $findings) {
            $row   = $this->matrix->lookup($source);
            $files = [];

            foreach ($findings as $finding) {
                $files[$finding->file] = true;
            }

            $baselineCount = $baselineCounts[$source] ?? 0;
            $count         = count($findings);

            $summaries[] = [
                'source'        => $source,
                'count'         => $count,
                'fileCount'     => count($files),
                'files'         => array_keys($files),
                'equivalent'    => $row?->equivalent ?? 'Not mapped in `docs/v1/research/rule-matrix.md`',
                'status'        => $row?->status ?? '',
                'category'      => $row?->category ?? 'unmapped',
                'matrixRules'   => $row?->rules ?? [],
                'baselineCount' => $baselineCount,
                'newCount'      => max(0, $count - $baselineCount),
                'resolvedCount' => max(0, $baselineCount - $count),
                'findings'      => $findings,
            ];
        }

        usort($summaries, static function (array $left, array $right): int {
            $byCount = $right['count'] <=> $left['count'];

            if ($byCount !== 0) {
                return $byCount;
            }

            return strcmp((string) $left['source'], (string) $right['source']);
        });

        return $summaries;
    }

    /**
     * @param list<PhpcsFinding> $findings
     * @return array<int, true>
     */
    private function lineMap(array $findings): array
    {
        $map = [];

        foreach ($findings as $finding) {
            $map[$finding->line] = true;
        }

        return $map;
    }

    /**
     * @param list<DiffHunk> $hunks
     * @param array<int, true> $findingLines
     * @return array<int, true>
     */
    private function touchedFindingLines(array $hunks, array $findingLines): array
    {
        $touched = [];

        foreach ($hunks as $hunk) {
            foreach ($hunk->newLines() as $line) {
                if (isset($findingLines[$line])) {
                    $touched[$line] = true;
                }
            }
        }

        return $touched;
    }
}
