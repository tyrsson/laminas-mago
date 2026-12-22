<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tools\StandardCompare;

use RuntimeException;
use Throwable;

use function array_slice;
use function basename;
use function dirname;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function getcwd;
use function implode;
use function is_array;
use function is_dir;
use function is_file;
use function is_resource;
use function json_decode;
use function rtrim;
use function str_contains;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;
use function sys_get_temp_dir;
use function trim;
use function uniqid;
use function unlink;

use const DIRECTORY_SEPARATOR;
use const PHP_BINARY;
use const PHP_EOL;
use const PHP_OS_FAMILY;

require_once __DIR__ . '/PhpcsFinding.php';
require_once __DIR__ . '/PhpcsReport.php';
require_once __DIR__ . '/RuleMatrix.php';
require_once __DIR__ . '/DiffParser.php';
require_once __DIR__ . '/ReportBuilder.php';
require_once __DIR__ . '/HtmlRenderer.php';

/**
 * Builds an HTML comparison between a Mago run and the Laminas coding standard.
 *
 * The working tree of --workspace is treated as the after-Mago state. The
 * --before-ref ref is checked out into a temporary worktree for the before-Mago
 * PHPCS run.
 */
function main(array $argv): int
{
    $options = parseOptions(array_slice($argv, 1));
    $cwd     = getcwd() ?: '.';

    $workspace = absolutePath($options['workspace'] ?? $cwd, $cwd);
    $beforeRef = $options['before-ref'] ?? 'HEAD';
    $magoRoot  = dirname(__DIR__, 2);
    $config    = absolutePath($options['config'] ?? $magoRoot . '/mago.toml', $cwd);
    $matrix    = absolutePath($options['matrix'] ?? $magoRoot . '/docs/v1/research/rule-matrix.md', $cwd);
    $output    = absolutePath($options['output'] ?? $cwd . '/standard-comparison.html', $cwd);

    if (! is_dir($workspace)) {
        throw new RuntimeException('Workspace does not exist: ' . $workspace);
    }

    $standard = $options['standard'] ?? defaultStandard($workspace);
    $standard = absolutePath($standard, $workspace);
    $phpcs    = absolutePath($options['phpcs'] ?? $workspace . '/vendor/bin/phpcs', $workspace);
    $paths    = parsePaths($options['paths'] ?? null);

    if (! is_file($phpcs)) {
        throw new RuntimeException('PHPCS executable not found: ' . $phpcs);
    }

    if (! is_file($standard)) {
        throw new RuntimeException('PHPCS standard not found: ' . $standard);
    }

    if (! is_file($matrix)) {
        throw new RuntimeException('Rule matrix not found: ' . $matrix);
    }

    $beforeCommit  = trim(runChecked(['git', '-C', $workspace, 'rev-parse', '--verify', $beforeRef . '^{commit}'])[1]);
    $repository    = repositoryName($workspace);
    $tempRoot      = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'laminas-standard-compare-' . uniqid();
    $beforeTree    = $tempRoot . DIRECTORY_SEPARATOR . 'before';
    $beforeReport  = $tempRoot . DIRECTORY_SEPARATOR . 'before-phpcs.json';
    $afterReport   = $tempRoot . DIRECTORY_SEPARATOR . 'after-phpcs.json';
    $worktreeAdded = false;

    mkdir($tempRoot, 0777, true);

    try {
        runChecked(['git', '-C', $workspace, 'worktree', 'add', '--detach', $beforeTree, $beforeCommit]);
        $worktreeAdded = true;

        $existingPaths = existingPaths($beforeTree, $paths);

        if ($existingPaths === []) {
            throw new RuntimeException(
                'No PHPCS scan paths exist in the before-Mago worktree: ' . implode(', ', $paths),
            );
        }

        runPhpcs($phpcs, $standard, $beforeTree, $existingPaths, $beforeReport);
        runPhpcs($phpcs, $standard, $workspace, existingPaths($workspace, $paths), $afterReport);

        $beforeData = PhpcsReport::fromFile($beforeReport);
        $afterData  = PhpcsReport::fromFile($afterReport);

        $diff = DiffParser::parse(
            runChecked(['git', '-C', $workspace, 'diff', '--no-color', '--unified=3', $beforeCommit])[1],
        );
        $numstat = DiffParser::parseNumstat(
            runChecked(['git', '-C', $workspace, 'diff', '--numstat', $beforeCommit])[1],
        );
        $ignoredDiff = DiffParser::parseNumstat(
            runChecked(['git', '-C', $workspace, 'diff', '--ignore-all-space', '--numstat', $beforeCommit])[1],
        );

        $meta = [
            'repository'    => $repository,
            'beforeRef'     => $beforeRef,
            'beforeCommit'  => substr($beforeCommit, 0, 12),
            'config'        => displayPath($config, $magoRoot),
            'phpcsStandard' => displayPath($standard, $workspace),
            'generatedAt'   => gmdate('Y-m-d H:i:s') . ' UTC',
        ];

        $report = (new ReportBuilder(RuleMatrix::fromFile($matrix)))->build(
            $beforeData,
            $afterData,
            $diff,
            $numstat,
            $ignoredDiff,
            $meta,
        );

        $html = (new HtmlRenderer())->render($report);

        $outputDir = dirname($output);

        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0777, true);
        }

        if (file_put_contents($output, $html) === false) {
            throw new RuntimeException('Unable to write report: ' . $output);
        }

        $summary = $report['summary'];

        echo 'PHPCS findings before Mago: ' . $summary['beforeErrors'] . PHP_EOL;
        echo 'PHPCS findings after Mago: ' . $summary['afterErrors'] . PHP_EOL;
        echo
            'Files changed by Mago: '
                . $summary['changedFiles']
                . ' ('
                . $summary['filesWithFindings']
                . ' with remaining findings)'
                . PHP_EOL;
        echo
            'Diff hunks: '
                . $summary['totalHunks']
                . ' total, '
                . $summary['signalHunks']
                . ' signal, '
                . $summary['noiseHunks']
                . ' noise'
                . PHP_EOL;
        echo 'Report: ' . $output . PHP_EOL;

        return 0;
    } finally {
        if ($worktreeAdded) {
            run(['git', '-C', $workspace, 'worktree', 'remove', '--force', $beforeTree]);
        }

        run(['git', '-C', $workspace, 'worktree', 'prune']);
        removeTree($tempRoot);
    }
}

/**
 * @return array<string, string>
 */
function parseOptions(array $args): array
{
    $options = [];
    $count   = count($args);
    $index   = 0;

    while ($index < $count) {
        $arg = $args[$index];
        $index++;

        if (! str_starts_with($arg, '--')) {
            throw new RuntimeException('Unexpected argument: ' . $arg);
        }

        $arg = substr($arg, 2);

        if (str_contains($arg, '=')) {
            [$name, $value] = explode('=', $arg, 2);
            $options[$name] = $value;
            continue;
        }

        $next = $args[$index] ?? null;

        if ($next === null || str_starts_with($next, '--')) {
            $options[$arg] = '1';
            continue;
        }

        $options[$arg] = $next;
        $index++;
    }

    return $options;
}

function parsePaths(?string $value): array
{
    if ($value === null || $value === '') {
        return ['src', 'test'];
    }

    $paths = [];

    foreach (explode(',', $value) as $path) {
        $path = trim($path);

        if ($path !== '') {
            $paths[] = $path;
        }
    }

    return $paths === [] ? ['src', 'test'] : $paths;
}

/**
 * @param list<string> $paths
 * @return list<string>
 */
function existingPaths(string $root, array $paths): array
{
    $existing = [];

    foreach ($paths as $path) {
        if (file_exists($root . DIRECTORY_SEPARATOR . $path)) {
            $existing[] = $path;
        }
    }

    return $existing;
}

function defaultStandard(string $workspace): string
{
    $candidates = ['phpcs.xml', 'phpcs.xml.dist'];

    foreach ($candidates as $candidate) {
        if (is_file($workspace . DIRECTORY_SEPARATOR . $candidate)) {
            return $workspace . DIRECTORY_SEPARATOR . $candidate;
        }
    }

    return $workspace . DIRECTORY_SEPARATOR . $candidates[0];
}

function repositoryName(string $workspace): string
{
    $composer = $workspace . DIRECTORY_SEPARATOR . 'composer.json';

    if (is_file($composer)) {
        $contents = file_get_contents($composer);

        if ($contents !== false) {
            $decoded = json_decode($contents, true);

            if (is_array($decoded) && isset($decoded['name']) && is_string($decoded['name'])) {
                return $decoded['name'];
            }
        }
    }

    return basename($workspace);
}

function absolutePath(string $path, ?string $base = null): string
{
    $path = str_replace('\\', DIRECTORY_SEPARATOR, $path);

    if (
        str_starts_with($path, '/')
        || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1
        || preg_match('#^[A-Za-z][A-Za-z0-9+.-]*://#', $path) === 1
    ) {
        return $path;
    }

    $base = $base ?? getcwd() ?: '.';

    return rtrim($base, '\\/') . DIRECTORY_SEPARATOR . $path;
}

function displayPath(string $path, string $root): string
{
    $normalizedPath = str_replace('\\', '/', rtrim($path, '\\/'));
    $normalizedRoot = str_replace('\\', '/', rtrim($root, '\\/')) . '/';

    if (str_starts_with($normalizedPath, $normalizedRoot)) {
        return substr($normalizedPath, strlen($normalizedRoot));
    }

    return $normalizedPath;
}

/**
 * @param list<string> $paths
 */
function runPhpcs(string $phpcs, string $standard, string $cwd, array $paths, string $reportFile): void
{
    if ($paths === []) {
        throw new RuntimeException('No scan paths exist in ' . $cwd);
    }

    $command = [
        PHP_BINARY,
        $phpcs,
        '--report=json',
        '--report-file=' . $reportFile,
        '--no-cache',
        '--standard=' . $standard,
        ...$paths,
    ];

    [$exitCode, $stdout, $stderr] = run($command, $cwd);

    if ($exitCode > 2) {
        throw new RuntimeException(
            'PHPCS failed with exit code ' . $exitCode . ':' . PHP_EOL . $stderr . PHP_EOL . $stdout,
        );
    }

    if (! is_file($reportFile)) {
        throw new RuntimeException('PHPCS did not write a report file:' . PHP_EOL . $stderr . PHP_EOL . $stdout);
    }
}

/**
 * @param list<string> $command
 * @return array{0: int, 1: string, 2: string}
 */
function runChecked(array $command, ?string $cwd = null): array
{
    [$exitCode, $stdout, $stderr] = run($command, $cwd);

    if ($exitCode !== 0) {
        throw new RuntimeException(
            'Command failed (' . $exitCode . '): ' . implode(' ', $command) . PHP_EOL . $stderr . PHP_EOL . $stdout,
        );
    }

    return [$exitCode, $stdout, $stderr];
}

/**
 * @param list<string> $command
 * @return array{0: int, 1: string, 2: string}
 */
function run(array $command, ?string $cwd = null): array
{
    $null    = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
    $outFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'standard-compare-out-' . uniqid();
    $errFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'standard-compare-err-' . uniqid();

    $descriptors = [
        0 => ['file', $null, 'r'],
        1 => ['file', $outFile, 'w'],
        2 => ['file', $errFile, 'w'],
    ];

    $process = proc_open($command, $descriptors, $pipes, $cwd);

    if (! is_resource($process)) {
        throw new RuntimeException('Unable to start process: ' . implode(' ', $command));
    }

    $exitCode = proc_close($process);
    $stdout   = is_file($outFile) ? (string) file_get_contents($outFile) : '';
    $stderr   = is_file($errFile) ? (string) file_get_contents($errFile) : '';

    @unlink($outFile);
    @unlink($errFile);

    return [$exitCode, $stdout, $stderr];
}

function removeTree(string $path): void
{
    if (is_file($path) || is_link($path)) {
        @unlink($path);

        return;
    }

    if (! is_dir($path)) {
        return;
    }

    foreach (scandir($path) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }

        removeTree($path . DIRECTORY_SEPARATOR . $entry);
    }

    @rmdir($path);
}

try {
    $exitCode = main($_SERVER['argv'] ?? []);
} catch (Throwable $throwable) {
    fwrite(STDERR, 'standard-compare: ' . $throwable->getMessage() . PHP_EOL);
    $exitCode = 1;
}

exit($exitCode);
