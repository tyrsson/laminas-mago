<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tests;

use Laminas\MagoExtension\Tests\TestAsset\MagoTestHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function basename;
use function dirname;
use function file_get_contents;
use function glob;
use function is_file;
use function is_string;
use function realpath;
use function sort;
use function str_replace;

use const DIRECTORY_SEPARATOR;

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
        $workspace = MagoTestHelper::createWorkspace($input, self::configuration());
        $ruleCode  = 'laminas/' . $ruleSlug;

        try {
            [$exitCode, $output] = MagoTestHelper::run([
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

            [$secondExitCode, $secondOutput] = MagoTestHelper::run([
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

            [$lintExitCode, $lintOutput] = MagoTestHelper::run([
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
            MagoTestHelper::removeWorkspace($workspace);
        }
    }

    private static function configuration(): string
    {
        $worker = realpath(self::WORKER);
        $worker = str_replace('\\', '/', $worker === false ? self::WORKER : $worker);

        return (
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
                . "\n"
        );
    }
}
