<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function basename;
use function bin2hex;
use function copy;
use function dirname;
use function explode;
use function fclose;
use function file_get_contents;
use function file_put_contents;
use function getenv;
use function glob;
use function is_dir;
use function is_file;
use function is_resource;
use function is_string;
use function mkdir;
use function proc_close;
use function proc_open;
use function random_bytes;
use function realpath;
use function rmdir;
use function rtrim;
use function scandir;
use function sort;
use function str_replace;
use function stream_get_contents;
use function sys_get_temp_dir;
use function unlink;

use const DIRECTORY_SEPARATOR;
use const PATH_SEPARATOR;

final class AutofixTest extends TestCase
{
    private const string FIXTURE_ROOT = __DIR__ . '/../autofix';

    private const string WORKER = __DIR__ . '/../corpus/worker.php';

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideAutofixFixtures(): iterable
    {
        $inputs = glob(self::FIXTURE_ROOT . '/*/*/input.php');

        if ($inputs === false) {
            throw new RuntimeException('Unable to enumerate autofix fixtures.');
        }

        sort($inputs);

        foreach ($inputs as $input) {
            $caseDirectory = dirname($input);
            $ruleSlug      = basename(dirname($caseDirectory));
            $case          = basename($caseDirectory);
            $expected      = $caseDirectory . '/expected.php';

            if (! is_file($expected)) {
                throw new RuntimeException(
                    'Missing expected output for autofix fixture ' . $ruleSlug . '/' . $case . '.',
                );
            }

            yield $ruleSlug . '/' . $case => [$ruleSlug, $input, $expected];
        }
    }

    #[DataProvider('provideAutofixFixtures')]
    public function testAutofixProducesExpectedOutput(string $ruleSlug, string $input, string $expected): void
    {
        $workspace = self::createWorkspace($input);
        $ruleCode  = 'laminas/' . $ruleSlug;

        try {
            [$exitCode, $output] = self::runMago([
                '--workspace',
                $workspace,
                'lint',
                'input.php',
                '--only',
                $ruleCode,
                '--fix',
            ]);

            self::assertSame(0, $exitCode, 'Mago fix failed for ' . $ruleCode . ':' . "\n" . $output);

            $expectedContents = file_get_contents($expected);
            $fixedContents    = file_get_contents($workspace . DIRECTORY_SEPARATOR . 'input.php');

            if (! is_string($expectedContents) || ! is_string($fixedContents)) {
                throw new RuntimeException('Unable to read autofix fixture contents.');
            }

            self::assertNotSame(
                file_get_contents($input),
                $expectedContents,
                'Autofix fixture ' . $ruleSlug . ' must change the input.',
            );
            self::assertSame($expectedContents, $fixedContents, 'Unexpected autofix output for ' . $ruleSlug . '.');

            [$secondExitCode, $secondOutput] = self::runMago([
                '--workspace',
                $workspace,
                'lint',
                'input.php',
                '--only',
                $ruleCode,
                '--fix',
            ]);

            self::assertSame(
                0,
                $secondExitCode,
                'Second Mago fix failed for ' . $ruleCode . ':' . "\n" . $secondOutput,
            );
            self::assertSame(
                $expectedContents,
                file_get_contents($workspace . DIRECTORY_SEPARATOR . 'input.php'),
                'Autofix for ' . $ruleSlug . ' is not idempotent.',
            );

            [$lintExitCode, $lintOutput] = self::runMago([
                '--workspace',
                $workspace,
                'lint',
                'input.php',
                '--only',
                $ruleCode,
                '--reporting-format=medium',
            ]);

            self::assertSame(
                0,
                $lintExitCode,
                'Remaining ' . $ruleCode . ' issues after autofix:' . "\n" . $lintOutput,
            );
        } finally {
            self::removeWorkspace($workspace);
        }
    }

    private static function createWorkspace(string $input): string
    {
        $workspace = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'laminas-mago-autofix-' . bin2hex(random_bytes(8));

        if (! mkdir($workspace, 0o777, true) && ! is_dir($workspace)) {
            throw new RuntimeException('Unable to create temporary workspace ' . $workspace . '.');
        }

        if (! copy($input, $workspace . DIRECTORY_SEPARATOR . 'input.php')) {
            throw new RuntimeException('Unable to copy autofix fixture into ' . $workspace . '.');
        }

        $worker = realpath(self::WORKER);
        $worker = str_replace('\\', '/', $worker === false ? self::WORKER : $worker);

        $configuration =
            'version = "1.66.2"'
            . "\n"
            . 'php-version = "8.3.0"'
            . "\n\n"
            . '[source]'
            . "\n"
            . 'paths = ["."]'
            . "\n\n"
            . '[linter]'
            . "\n"
            . 'minimum-fail-level = "Help"'
            . "\n\n"
            . '[extension-hosts.laminas]'
            . "\n"
            . 'command = ["php", "'
            . $worker
            . '"]'
            . "\n"
            . 'workers = 1'
            . "\n";

        if (file_put_contents($workspace . DIRECTORY_SEPARATOR . 'mago.toml', $configuration) === false) {
            throw new RuntimeException('Unable to write mago.toml into ' . $workspace . '.');
        }

        return $workspace;
    }

    private static function removeWorkspace(string $workspace): void
    {
        $entries = scandir($workspace);

        if ($entries !== false) {
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }

                unlink($workspace . DIRECTORY_SEPARATOR . $entry);
            }
        }

        rmdir($workspace);
    }

    /**
     * @param list<string> $arguments
     *
     * @return array{int, string}
     */
    private static function runMago(array $arguments): array
    {
        $command = [self::findMago(), '--no-version-check', ...$arguments];

        /** @var array<int, resource> $pipes */
        $pipes   = [];
        $process = proc_open(
            $command,
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
        );

        if (! is_resource($process)) {
            throw new RuntimeException('Unable to start Mago.');
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        return [$exitCode, ($stdout === false ? '' : $stdout) . ($stderr === false ? '' : $stderr)];
    }

    private static function findMago(): string
    {
        $configured = getenv('MAGO_BINARY');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $path  = getenv('PATH');
        $path  = is_string($path) ? $path : '';
        $names = DIRECTORY_SEPARATOR === '\\' ? ['mago.exe', 'mago.bat', 'mago'] : ['mago'];

        foreach (explode(PATH_SEPARATOR, $path) as $directory) {
            if ($directory === '') {
                continue;
            }

            foreach ($names as $name) {
                $candidate = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $name;

                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        throw new RuntimeException(
            'Mago binary not found on PATH. Install Mago 1.66.2 before running the autofix tests.',
        );
    }
}
