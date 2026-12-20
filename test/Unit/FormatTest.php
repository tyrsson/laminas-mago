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
use function realpath;
use function sort;
use function str_replace;

use const DIRECTORY_SEPARATOR;

final class FormatTest extends TestCase
{
    private const string FIXTURE_ROOT = __DIR__ . '/../format';

    private const string CONFIG = __DIR__ . '/../../mago.toml';

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideFormattingFixtures(): iterable
    {
        $inputs = glob(self::FIXTURE_ROOT . '/*/input.php');

        if ($inputs === false) {
            throw new RuntimeException('Unable to enumerate formatting fixtures.');
        }

        sort($inputs);

        foreach ($inputs as $input) {
            $caseDirectory = dirname($input);
            $expected      = $caseDirectory . '/expected.php';

            if (! is_file($expected)) {
                throw new RuntimeException(
                    'Missing expected output for formatting fixture ' . basename($caseDirectory) . '.',
                );
            }

            yield basename($caseDirectory) => [$input, $expected];
        }
    }

    #[DataProvider('provideFormattingFixtures')]
    public function testFormattingMatchesShippedConfiguration(string $input, string $expected): void
    {
        $workspace = MagoTestHelper::createWorkspace($input);
        $config    = realpath(self::CONFIG);
        $config    = str_replace('\\', '/', $config === false ? self::CONFIG : $config);

        try {
            [$exitCode, $output] = MagoTestHelper::run([
                '--workspace',
                $workspace,
                '--config',
                $config,
                'format',
                'input.php',
            ]);

            self::assertSame(0, $exitCode, 'Mago format failed:' . "\n" . $output);

            $expectedContents  = file_get_contents($expected);
            $formattedContents = file_get_contents($workspace . DIRECTORY_SEPARATOR . 'input.php');

            if ($expectedContents === false || $formattedContents === false) {
                throw new RuntimeException('Unable to read formatting fixture contents.');
            }

            self::assertNotSame(
                file_get_contents($input),
                $expectedContents,
                'Formatting fixture must change the input: ' . $input,
            );
            self::assertSame($expectedContents, $formattedContents);

            [$checkExitCode, $checkOutput] = MagoTestHelper::run([
                '--workspace',
                $workspace,
                '--config',
                $config,
                'format',
                '--check',
                'input.php',
            ]);

            self::assertSame(0, $checkExitCode, 'Formatting is not idempotent:' . "\n" . $checkOutput);
        } finally {
            MagoTestHelper::removeWorkspace($workspace);
        }
    }
}
