<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tests\TestAsset;

use Random\RandomException;
use RuntimeException;

use function bin2hex;
use function copy;
use function explode;
use function fclose;
use function file_put_contents;
use function getenv;
use function is_dir;
use function is_file;
use function is_resource;
use function is_string;
use function mkdir;
use function proc_close;
use function proc_open;
use function random_bytes;
use function rmdir;
use function rtrim;
use function scandir;
use function stream_get_contents;
use function sys_get_temp_dir;
use function unlink;

use const DIRECTORY_SEPARATOR;
use const PATH_SEPARATOR;

final class MagoTestHelper
{
    /**
     * @throws RandomException
     * @throws RuntimeException
     */
    public static function createWorkspace(string $input, ?string $configuration = null): string
    {
        $workspace = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'laminas-mago-test-' . bin2hex(random_bytes(8));

        if (! mkdir($workspace, 0o777, true) && ! is_dir($workspace)) {
            throw new RuntimeException('Unable to create temporary workspace ' . $workspace . '.');
        }

        if (! copy($input, $workspace . DIRECTORY_SEPARATOR . 'input.php')) {
            throw new RuntimeException('Unable to copy fixture into ' . $workspace . '.');
        }

        if (
            $configuration !== null
            && file_put_contents($workspace . DIRECTORY_SEPARATOR . 'mago.toml', $configuration) === false
        ) {
            throw new RuntimeException('Unable to write mago.toml into ' . $workspace . '.');
        }

        return $workspace;
    }

    public static function removeWorkspace(string $workspace): void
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
     *
     * @throws RuntimeException
     */
    public static function run(array $arguments): array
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

    /**
     * @throws RuntimeException
     */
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
            'Mago binary not found on PATH. Install Mago 1.66.2 before running the tests.',
        );
    }
}
