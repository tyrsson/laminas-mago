<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tools\StandardCompare;

use function array_key_exists;
use function array_map;
use function count;
use function htmlspecialchars;
use function implode;
use function max;
use function number_format;
use function preg_replace;
use function rtrim;
use function sprintf;
use function strtolower;

use const ENT_QUOTES;
use const ENT_SUBSTITUTE;
use const PHP_EOL;

final class HtmlRenderer
{
    private const array CATEGORY_LABELS = [
        'formatter' => 'Mago formatter behavior',
        'extension' => 'Extension rule',
        'analyzer'  => 'Analyzer',
        'gap'       => 'Rule gap',
        'mago'      => 'Mago rule',
        'unmapped'  => 'Unmapped in rule matrix',
    ];

    /**
     * @param array<string, mixed> $report
     */
    public function render(array $report): string
    {
        $meta    = $report['meta'];
        $summary = $report['summary'];

        $html   = [];
        $html[] = '<!DOCTYPE html>';
        $html[] = '<html lang="en">';
        $html[] = '<head>';
        $html[] = '<meta charset="utf-8">';
        $html[] = '<meta name="viewport" content="width=device-width, initial-scale=1">';
        $html[] = '<title>Mago run vs Laminas coding standard: ' . $this->e((string) $meta['repository']) . '</title>';
        $html[] = '<style>';
        $html[] = $this->css();
        $html[] = '</style>';
        $html[] = '</head>';
        $html[] = '<body>';
        $html[] = '<main>';

        $html[] = '<header class="page-header">';
        $html[] = '<p class="eyebrow">Laminas coding standard comparison</p>';
        $html[] = '<h1>Mago run vs Laminas coding standard</h1>';
        $html[] = '<p class="lede">How close the Mago run result is to the current Laminas coding standard, with formatting noise removed from the review surface.</p>';
        $html[] = '<dl class="meta">';
        $html[] = '<div><dt>Repository</dt><dd>' . $this->e((string) $meta['repository']) . '</dd></div>';
        $html[] =
            '<div><dt>Before Mago</dt><dd><code>'
            . $this->e((string) $meta['beforeRef'])
            . '</code> <span class="muted">('
            . $this->e((string) $meta['beforeCommit'])
            . ')</span></dd></div>';
        $html[] = '<div><dt>Mago config</dt><dd><code>' . $this->e((string) $meta['config']) . '</code></dd></div>';
        $html[] = '<div><dt>Standard</dt><dd><code>' . $this->e((string) $meta['phpcsStandard']) . '</code></dd></div>';
        $html[] = '<div><dt>Generated</dt><dd>' . $this->e((string) $meta['generatedAt']) . '</dd></div>';
        $html[] = '</dl>';
        $html[] = '</header>';

        $html[] = '<section class="cards" aria-label="Summary">';
        $html[] = $this->card(
            'Reported by PHPCS after Mago',
            $this->number((int) $summary['afterErrors']),
            'Before Mago: '
                . $this->number((int) $summary['beforeErrors'])
                . ' (net '
                . $this->signed((int) $summary['netDeviation'])
                . ')',
            'card-alert',
        );
        $html[] = $this->card(
            'Files reported by PHPCS',
            $this->number((int) $summary['filesWithFindings']),
            'Of ' . $this->number((int) $summary['changedFiles']) . ' files changed by the Mago run',
            '',
        );
        $html[] = $this->card(
            'Noise-only files',
            $this->number((int) $summary['noiseOnlyFiles']),
            'Changed files with no remaining standard findings',
            'card-muted',
        );
        $html[] = $this->card(
            'Signal hunks',
            $this->number((int) $summary['signalHunks']),
            'Of ' . $this->number((int) $summary['totalHunks']) . ' diff hunks touch a remaining deviation',
            '',
        );
        $html[] = $this->card(
            'Diff churn',
            $this->number((int) $summary['totalChurn']),
            '+'
                . $this->number((int) $summary['totalAdded'])
                . ' / -'
                . $this->number((int) $summary['totalDeleted'])
                . ' across '
                . $this->number((int) $summary['changedFiles'])
                . ' files',
            '',
        );
        $html[] = $this->card(
            'Whitespace-only churn',
            $this->number((int) $summary['whitespaceChurn']),
            'Removed from the review surface ('
                . $this->percent((int) $summary['whitespaceChurn'], (int) $summary['totalChurn'])
                . ' of churn)',
            'card-muted',
        );
        $html[] = '</section>';

        $html[] = $this->renderSources($report['sources'], $report['categories'], (int) $summary['afterErrors']);
        $html[] = $this->renderFilesTable($report['files']);
        $html[] = $this->renderSignalDiff($report['signalFiles']);
        $html[] = $this->renderNoiseFiles($report['noiseFiles']);

        $html[] = '<footer class="page-footer">';
        $html[] = '<h2>How this comparison is built</h2>';
        $html[] = '<ul>';
        $html[] = '<li>Before Mago findings come from a plain PHPCS scan of the selected Git ref. No Mago baseline file or PHPCS suppression is involved.</li>';
        $html[] = '<li>After Mago findings come from PHPCS on the working tree after the Mago run.</li>';
        $html[] = '<li>Diff churn comes from <code>git diff</code> between the commit before Mago and the working tree after Mago.</li>';
        $html[] = '<li>Whitespace-only churn is estimated from <code>git diff --ignore-all-space --numstat</code>.</li>';
        $html[] = '<li>Signal hunks are diff hunks whose new-side lines overlap a remaining PHPCS finding. All other hunks are collapsed as noise.</li>';
        $html[] = '<li>Rule classification comes from <code>docs/v1/research/rule-matrix.md</code> in the laminas-mago repository.</li>';
        $html[] = '</ul>';
        $html[] = '</footer>';

        $html[] = '</main>';
        $html[] = '</body>';
        $html[] = '</html>';

        return implode(PHP_EOL, $html) . PHP_EOL;
    }

    /**
     * @param list<array<string, mixed>> $sources
     * @param array<string, int> $categories
     */
    private function renderSources(array $sources, array $categories, int $afterErrors): string
    {
        $html   = [];
        $html[] = '<section>';
        $html[] = '<div class="section-heading">';
        $html[] = '<div><h2>Reported by PHPCS, by rule</h2>';
        $html[] = '<p class="section-note">Each rule below is still reported by the Laminas coding standard after the Mago run. The bar length is relative to the largest remaining rule.</p></div>';
        $html[] = '<div class="category-chips">';

        foreach (self::CATEGORY_LABELS as $key => $label) {
            if (! array_key_exists($key, $categories)) {
                continue;
            }

            $html[] =
                '<span class="chip chip-'
                . $key
                . '">'
                . $this->e($label)
                . ': '
                . $this->number((int) $categories[$key])
                . '</span>';
        }

        $html[] = '</div>';
        $html[] = '</div>';

        if ($sources === []) {
            $html[] = '<p class="empty-state">No remaining PHPCS violations were reported.</p>';
            $html[] = '</section>';

            return implode(PHP_EOL, $html);
        }

        $maxCount = max(1, max(array_map(static fn(array $source): int => (int) $source['count'], $sources)));
        $html[]   = '<div class="rule-list">';

        foreach ($sources as $source) {
            $count    = (int) $source['count'];
            $width    = $this->percent($count, $maxCount);
            $category = (string) $source['category'];
            $label    = self::CATEGORY_LABELS[$category] ?? $category;

            $html[] = '<details class="rule-card">';
            $html[] = '<summary>';
            $html[] =
                '<span class="bar-track"><span class="bar bar-'
                . $this->classToken($category)
                . '" style="width:'
                . $width
                . '%"></span></span>';
            $html[] = '<span class="rule-name"><code>' . $this->e((string) $source['source']) . '</code></span>';
            $html[] = '<span class="rule-count">' . $this->number($count) . '</span>';
            $html[] =
                '<span class="rule-files">'
                . $this->number((int) $source['fileCount'])
                . ' file'
                . ((int) $source['fileCount'] === 1 ? '' : 's')
                . '</span>';
            $html[] = '<span class="chip chip-' . $this->classToken($category) . '">' . $this->e($label) . '</span>';
            $html[] = '</summary>';
            $html[] = '<div class="rule-body">';
            $html[] = '<dl class="rule-meta">';
            $html[] =
                '<div><dt>Mapped Mago equivalent</dt><dd>'
                . $this->inline((string) $source['equivalent'])
                . '</dd></div>';

            if ((string) $source['status'] !== '') {
                $html[] =
                    '<div><dt>Rule matrix status</dt><dd>' . $this->inline((string) $source['status']) . '</dd></div>';
            }

            $html[] =
                '<div><dt>Before Mago to After Mago</dt><dd>'
                . $this->number((int) $source['beforeCount'])
                . ' to '
                . $this->number($count)
                . ' ('
                . $this->signed((int) $source['newCount'] - (int) $source['resolvedCount'])
                . ')</dd></div>';
            $html[] = '</dl>';
            $html[] = '<table class="findings-table">';
            $html[] = '<thead><tr><th>Location</th><th>Message</th></tr></thead>';
            $html[] = '<tbody>';

            foreach ($source['findings'] as $finding) {
                $html[] =
                    '<tr><td class="location"><code>'
                    . $this->e($finding->file)
                    . ':'
                    . $finding->line
                    . '</code></td><td>'
                    . $this->inline($finding->message)
                    . '</td></tr>';
            }

            $html[] = '</tbody></table>';
            $html[] = '</div>';
            $html[] = '</details>';
        }

        $html[] = '</div>';
        $html[] = '</section>';

        return implode(PHP_EOL, $html);
    }

    /**
     * @param list<array<string, mixed>> $files
     */
    private function renderFilesTable(array $files): string
    {
        $html   = [];
        $html[] = '<section>';
        $html[] = '<h2>Changed files</h2>';
        $html[] = '<p class="section-note">Every file touched by the Mago run, ordered by remaining deviations. Whitespace-only churn is shown separately from substantive churn.</p>';
        $html[] = '<div class="table-wrap">';
        $html[] = '<table class="files-table">';
        $html[] = '<thead><tr><th>File</th><th class="numeric">Findings</th><th class="numeric">Signal hunks</th><th class="numeric">Noise hunks</th><th class="numeric">Substantive churn</th><th class="numeric">Whitespace-only</th></tr></thead>';
        $html[] = '<tbody>';

        foreach ($files as $file) {
            $findings = (int) $file['findingsCount'];
            $rowClass = $findings > 0 ? 'row-signal' : 'row-noise';
            $html[]   = '<tr class="' . $rowClass . '">';
            $html[]   = '<td><code>' . $this->e((string) $file['path']) . '</code></td>';
            $html[] =
                '<td class="numeric">'
                . (
                    $findings > 0
                        ? '<span class="badge badge-alert">' . $this->number($findings) . '</span>'
                        : '<span class="muted">0</span>'
                )
                . '</td>';
            $html[] = '<td class="numeric">' . $this->number((int) $file['signalHunks']) . '</td>';
            $html[] = '<td class="numeric">' . $this->number((int) $file['noiseHunks']) . '</td>';
            $html[] =
                '<td class="numeric">+'
                . $this->number((int) $file['substantiveAdded'])
                . ' / -'
                . $this->number((int) $file['substantiveDeleted'])
                . '</td>';
            $html[] = '<td class="numeric">' . $this->number((int) $file['whitespaceChurn']) . '</td>';
            $html[] = '</tr>';
        }

        $html[] = '</tbody>';
        $html[] = '</table>';
        $html[] = '</div>';
        $html[] = '</section>';

        return implode(PHP_EOL, $html);
    }

    /**
     * @param list<array<string, mixed>> $signalFiles
     */
    private function renderSignalDiff(array $signalFiles): string
    {
        $html   = [];
        $html[] = '<section>';
        $html[] = '<h2>Signal diff by file</h2>';
        $html[] = '<p class="section-note">Only diff hunks that touch a remaining PHPCS finding are shown. Hunks without a standard finding are collapsed as noise.</p>';

        if ($signalFiles === []) {
            $html[] = '<p class="empty-state">No remaining deviations to show.</p>';
            $html[] = '</section>';

            return implode(PHP_EOL, $html);
        }

        foreach ($signalFiles as $file) {
            $findings   = $file['findings'];
            $findingMap = [];

            foreach ($findings as $finding) {
                $findingMap[$finding->line][] = $finding;
            }

            $signalHunks = $file['signalHunks'];
            $html[]      = '<details class="file-diff">';
            $html[]      = '<summary>';
            $html[]      = '<code>' . $this->e((string) $file['path']) . '</code>';
            $html[] =
                '<span class="badge badge-alert">'
                . $this->number(count($findings))
                . ' finding'
                . (count($findings) === 1 ? '' : 's')
                . '</span>';
            $html[] =
                '<span class="summary-note">'
                . $this->number(count($signalHunks))
                . ' signal hunk'
                . (count($signalHunks) === 1 ? '' : 's')
                . ' shown</span>';
            $html[] = '</summary>';
            $html[] = '<div class="file-diff-body">';
            $html[] = '<table class="findings-table">';
            $html[] = '<thead><tr><th>Line</th><th>PHPCS rule</th><th>Message</th></tr></thead>';
            $html[] = '<tbody>';

            foreach ($findings as $finding) {
                $html[] =
                    '<tr><td class="location"><code>'
                    . $finding->line
                    . '</code></td><td><code>'
                    . $this->e($finding->source)
                    . '</code></td><td>'
                    . $this->inline($finding->message)
                    . '</td></tr>';
            }

            $html[] = '</tbody></table>';

            if ($file['unchangedFindings'] !== []) {
                $html[] =
                    '<p class="note">'
                    . $this->number(count($file['unchangedFindings']))
                    . ' finding'
                    . (count($file['unchangedFindings']) === 1 ? '' : 's')
                    . ' sit on lines that are not part of a diff hunk.</p>';
            }

            foreach ($signalHunks as $hunk) {
                $html[] = $this->renderHunk($hunk, $findingMap);
            }

            $html[] = '</div>';
            $html[] = '</details>';
        }

        $html[] = '</section>';

        return implode(PHP_EOL, $html);
    }

    /**
     * @param array<int, list<PhpcsFinding>> $findingMap
     */
    private function renderHunk(DiffHunk $hunk, array $findingMap): string
    {
        $html   = [];
        $html[] = '<div class="hunk">';
        $html[] =
            '<div class="hunk-header">@@ -'
            . $hunk->oldStart
            . ','
            . $hunk->oldCount
            . ' +'
            . $hunk->newStart
            . ','
            . $hunk->newCount
            . ' @@</div>';
        $html[] = '<table class="diff-table">';
        $html[] = '<tbody>';

        foreach ($hunk->lines as $line) {
            $classes = ['diff-' . $this->lineTypeClass($line->type)];

            if ($line->newLine !== null && isset($findingMap[$line->newLine])) {
                $classes[] = 'diff-finding';
            }

            $html[] = '<tr class="' . implode(' ', $classes) . '">';
            $html[] = '<td class="diff-number">' . ($line->oldLine === null ? '' : $line->oldLine) . '</td>';
            $html[] = '<td class="diff-number">' . ($line->newLine === null ? '' : $line->newLine) . '</td>';
            $html[] = '<td class="diff-sign">' . $this->e($line->type === ' ' ? ' ' : $line->type) . '</td>';
            $html[] = '<td class="diff-code">' . $this->e($line->content);

            if ($line->newLine !== null && isset($findingMap[$line->newLine])) {
                foreach ($findingMap[$line->newLine] as $finding) {
                    $html[] = '<span class="finding-marker">' . $this->e($finding->source) . '</span>';
                }
            }

            $html[] = '</td>';
            $html[] = '</tr>';
        }

        $html[] = '</tbody>';
        $html[] = '</table>';
        $html[] = '</div>';

        return implode(PHP_EOL, $html);
    }

    /**
     * @param list<array<string, mixed>> $noiseFiles
     */
    private function renderNoiseFiles(array $noiseFiles): string
    {
        $html   = [];
        $html[] = '<section>';
        $html[] = '<details class="noise-section">';
        $html[] =
            '<summary>Collapsed noise: changed files with no remaining standard findings ('
            . $this->number(count($noiseFiles))
            . ')</summary>';
        $html[] = '<div class="table-wrap">';
        $html[] = '<table class="files-table">';
        $html[] = '<thead><tr><th>File</th><th class="numeric">Diff churn</th><th class="numeric">Whitespace-only</th><th class="numeric">Hunks</th></tr></thead>';
        $html[] = '<tbody>';

        foreach ($noiseFiles as $file) {
            $churn = (int) $file['added'] + (int) $file['deleted'];
            $html[] =
                '<tr><td><code>'
                . $this->e((string) $file['path'])
                . '</code></td><td class="numeric">'
                . $this->number($churn)
                . '</td><td class="numeric">'
                . $this->number((int) $file['whitespaceChurn'])
                . '</td><td class="numeric">'
                . $this->number((int) $file['hunksTotal'])
                . '</td></tr>';
        }

        $html[] = '</tbody></table>';
        $html[] = '</div>';
        $html[] = '</details>';
        $html[] = '</section>';

        return implode(PHP_EOL, $html);
    }

    private function card(string $label, string $value, string $detail, string $class): string
    {
        return (
            '<article class="card '
                . $class
                . '"><p class="card-label">'
                . $this->e($label)
                . '</p><p class="card-value">'
                . $this->e($value)
                . '</p><p class="card-detail">'
                . $this->e($detail)
                . '</p></article>'
        );
    }

    private function lineTypeClass(string $type): string
    {
        return match ($type) {
            '+'     => 'add',
            '-'     => 'remove',
            default => 'context',
        };
    }

    private function signed(int $value): string
    {
        return $value > 0 ? '+' . $this->number($value) : $this->number($value);
    }

    private function number(int $value): string
    {
        return number_format($value);
    }

    private function percent(int $part, int $total): string
    {
        if ($total <= 0) {
            return '0%';
        }

        return rtrim(rtrim(sprintf('%.1f', ($part / $total) * 100), '0'), '.') . '%';
    }

    private function inline(string $text): string
    {
        $escaped  = $this->e($text);
        $replaced = preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped);

        return $replaced ?? $escaped;
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function classToken(string $value): string
    {
        $token = preg_replace('/[^a-z0-9-]+/', '-', strtolower($value));

        return $token === null || $token === '' ? 'other' : $token;
    }

    private function css(): string
    {
        return <<<'CSS'
                    :root {
                        color-scheme: light;
                        --bg: #f5f7fa;
                        --panel: #ffffff;
                        --ink: #17212b;
                        --muted: #5b6776;
                        --border: #d9e1ea;
                        --accent: #1d5fbf;
                        --alert: #b42318;
                        --alert-bg: #fff4f2;
                        --add-bg: #ecfdf3;
                        --remove-bg: #fff1f0;
                        --code-bg: #f0f3f7;
                    }
                    * { box-sizing: border-box; }
                    body { margin: 0; background: var(--bg); color: var(--ink); font: 15px/1.55 "Segoe UI", system-ui, -apple-system, sans-serif; }
                    main { max-width: 1280px; margin: 0 auto; padding: 32px 24px 56px; }
                    h1 { margin: 4px 0 8px; font-size: 30px; line-height: 1.2; letter-spacing: -0.01em; }
                    h2 { margin: 0 0 8px; font-size: 20px; }
                    section { margin-top: 28px; }
                    code { font-family: "Cascadia Code", Consolas, "Courier New", monospace; font-size: 0.92em; background: var(--code-bg); padding: 1px 4px; border-radius: 4px; }
                    .eyebrow { margin: 0; color: var(--accent); font-size: 12px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; }
                    .lede { max-width: 820px; margin: 0 0 18px; color: var(--muted); font-size: 16px; }
                    .meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 10px 24px; margin: 0; padding: 16px; background: var(--panel); border: 1px solid var(--border); border-radius: 10px; }
                    .meta div { min-width: 0; }
                    .meta dt { color: var(--muted); font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; }
                    .meta dd { margin: 2px 0 0; overflow-wrap: anywhere; }
                    .muted { color: var(--muted); }
                    .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-top: 20px; }
                    .card { padding: 16px; background: var(--panel); border: 1px solid var(--border); border-radius: 10px; }
                    .card-label { margin: 0; color: var(--muted); font-size: 12px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; }
                    .card-value { margin: 4px 0 2px; font-size: 30px; font-weight: 700; line-height: 1.1; }
                    .card-detail { margin: 0; color: var(--muted); font-size: 12px; }
                    .card-alert .card-value { color: var(--alert); }
                    .card-muted .card-value { color: var(--muted); }
                    .section-heading { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
                    .section-note { max-width: 760px; margin: 0; color: var(--muted); }
                    .category-chips { display: flex; flex-wrap: wrap; gap: 6px; }
                    .chip { display: inline-flex; align-items: center; padding: 3px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; }
                    .chip-formatter { background: #eef2ff; color: #3538cd; }
                    .chip-extension { background: #ecfdf3; color: #067647; }
                    .chip-analyzer { background: #f4f3ff; color: #5925dc; }
                    .chip-gap { background: #fffaeb; color: #b54708; }
                    .chip-mago { background: #eff8ff; color: #175cd3; }
                    .chip-unmapped { background: #fef3f2; color: #b42318; }
                    .rule-list { display: grid; gap: 10px; }
                    details.rule-card, details.file-diff, details.noise-section { background: var(--panel); border: 1px solid var(--border); border-radius: 10px; }
                    details.rule-card > summary { display: grid; grid-template-columns: 120px minmax(0, 1fr) 48px 72px auto; align-items: center; gap: 12px; padding: 12px 14px; cursor: pointer; }
                    details.rule-card > summary::marker { color: var(--muted); }
                    .bar-track { height: 10px; overflow: hidden; background: #e9eef4; border-radius: 999px; }
                    .bar { display: block; height: 100%; border-radius: 999px; background: var(--accent); }
                    .bar-extension { background: #12b76a; }
                    .bar-formatter { background: #444ce7; }
                    .bar-unmapped { background: #d92d20; }
                    .bar-analyzer { background: #7a5af8; }
                    .bar-gap { background: #f79009; }
                    .rule-name { min-width: 0; overflow-wrap: anywhere; }
                    .rule-name code { font-size: 0.82em; }
                    .rule-count { font-size: 18px; font-weight: 700; text-align: right; }
                    .rule-files { color: var(--muted); font-size: 12px; }
                    .rule-body { padding: 0 14px 14px; border-top: 1px solid var(--border); }
                    .rule-meta { display: grid; gap: 6px; margin: 12px 0; }
                    .rule-meta div { display: grid; grid-template-columns: 180px minmax(0, 1fr); gap: 10px; }
                    .rule-meta dt { color: var(--muted); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; }
                    .rule-meta dd { margin: 0; }
                    .findings-table, .files-table, .diff-table { width: 100%; border-collapse: collapse; font-size: 13px; }
                    .findings-table th, .findings-table td, .files-table th, .files-table td { padding: 6px 8px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: top; }
                    .findings-table th, .files-table th { color: var(--muted); font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; background: #f8fafc; }
                    .location { white-space: nowrap; }
                    .numeric { text-align: right !important; white-space: nowrap; }
                    .table-wrap { overflow-x: auto; background: var(--panel); border: 1px solid var(--border); border-radius: 10px; }
                    .row-noise td { color: var(--muted); }
                    .badge { display: inline-block; min-width: 26px; padding: 1px 7px; border-radius: 999px; font-size: 12px; font-weight: 700; text-align: center; }
                    .badge-alert { background: var(--alert-bg); color: var(--alert); }
                    details.file-diff { margin-top: 12px; overflow: hidden; }
                    details.file-diff > summary { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 12px 14px; cursor: pointer; }
                    .summary-note { color: var(--muted); font-size: 12px; }
                    .file-diff-body { padding: 0 14px 14px; border-top: 1px solid var(--border); }
                    .file-diff-body > .findings-table { margin: 12px 0; }
                    .note { margin: 8px 0; color: var(--muted); font-size: 13px; }
                    .hunk { margin-top: 12px; overflow-x: auto; border: 1px solid var(--border); border-radius: 8px; }
                    .hunk-header { padding: 6px 10px; color: var(--muted); font-family: "Cascadia Code", Consolas, monospace; font-size: 12px; background: #f1f5f9; border-bottom: 1px solid var(--border); }
                    .diff-table { border-collapse: collapse; }
                    .diff-table td { padding: 1px 8px; vertical-align: top; white-space: pre; font-family: "Cascadia Code", Consolas, "Courier New", monospace; font-size: 12.5px; line-height: 1.45; }
                    .diff-number { width: 44px; color: #8a96a6; text-align: right; user-select: none; border-right: 1px solid var(--border); }
                    .diff-sign { width: 16px; color: var(--muted); user-select: none; }
                    .diff-code { width: 100%; tab-size: 4; }
                    .diff-add { background: var(--add-bg); }
                    .diff-add .diff-sign { color: #067647; }
                    .diff-remove { background: var(--remove-bg); }
                    .diff-remove .diff-sign { color: #b42318; }
                    .diff-finding { box-shadow: inset 3px 0 0 var(--alert); }
                    .finding-marker { margin-left: 10px; padding: 0 5px; border-radius: 4px; background: var(--alert); color: #fff; font-family: "Segoe UI", sans-serif; font-size: 10px; font-weight: 600; vertical-align: middle; }
                    details.noise-section > summary { padding: 12px 14px; cursor: pointer; font-weight: 600; }
                    details.noise-section .table-wrap { border: 0; border-top: 1px solid var(--border); border-radius: 0; }
                    .empty-state { padding: 16px; background: var(--panel); border: 1px solid var(--border); border-radius: 10px; color: var(--muted); }
                    .page-footer { margin-top: 32px; padding-top: 16px; border-top: 1px solid var(--border); color: var(--muted); }
                    .page-footer h2 { color: var(--ink); font-size: 16px; }
                    .page-footer ul { margin: 8px 0 0; padding-left: 20px; }
                    @media (max-width: 760px) {
                        details.rule-card > summary { grid-template-columns: 90px minmax(0, 1fr) 44px; }
                        .rule-files, details.rule-card > summary .chip { display: none; }
                        .rule-meta div { grid-template-columns: 1fr; }
                    }
            CSS;
    }
}
