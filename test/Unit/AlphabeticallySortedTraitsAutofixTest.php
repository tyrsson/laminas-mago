<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tests;

use Laminas\MagoExtension\Tests\TestAsset\MagoTestHelper;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function file_get_contents;
use function realpath;
use function str_replace;
use function substr_count;

use const DIRECTORY_SEPARATOR;

final class AlphabeticallySortedTraitsAutofixTest extends TestCase
{
    private const string FIXTURE = __DIR__ . '/../safety/alphabetically-sorted-traits.php';

    private const string WORKER = __DIR__ . '/../corpus/worker.php';

    public function testUnsafeTraitLayoutsAreReportedButNotRewritten(): void
    {
        $workspace = MagoTestHelper::createWorkspace(self::FIXTURE, self::configuration());
        $original  = file_get_contents(self::FIXTURE);

        if ($original === false) {
            throw new RuntimeException('Unable to read trait safety fixture.');
        }

        try {
            [$lintExitCode, $lintOutput] = MagoTestHelper::run([
                '--workspace',
                $workspace,
                'lint',
                'input.php',
                '--only',
                'laminas/alphabetically-sorted-traits',
                '--reporting-format=medium',
            ]);

            self::assertSame(1, $lintExitCode, 'Expected trait issues to be reported:' . "\n" . $lintOutput);
            self::assertSame(
                3,
                substr_count($lintOutput, 'error[laminas/alphabetically-sorted-traits]'),
                'Unexpected number of trait issues:' . "\n" . $lintOutput,
            );
            self::assertStringContainsString(
                'Traits are incorrectly ordered. The first wrong one is TraitA',
                $lintOutput,
            );
            self::assertStringContainsString('Traits must be declared together.', $lintOutput);

            [$fixExitCode, $fixOutput] = MagoTestHelper::run([
                '--workspace',
                $workspace,
                'lint',
                'input.php',
                '--only',
                'laminas/alphabetically-sorted-traits',
                '--fix',
            ]);

            self::assertSame(0, $fixExitCode, 'Mago fix failed:' . "\n" . $fixOutput);
            self::assertStringContainsString('No fixes were applied.', $fixOutput);
            self::assertStringNotContainsString('Overlapping edit', $fixOutput);
            self::assertSame(
                $original,
                file_get_contents($workspace . DIRECTORY_SEPARATOR . 'input.php'),
                'Unsafe trait layouts must be left unchanged by autofix.',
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
                . 'minimum-fail-level = "Note"'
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
