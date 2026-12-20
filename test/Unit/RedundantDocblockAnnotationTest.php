<?php

declare(strict_types=1);

namespace LaminasTest\MagoExtension;

use LaminasTest\MagoExtension\TestAsset\MagoTestHelper;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function realpath;
use function str_replace;
use function substr_count;

use const PHP_BINARY;

final class RedundantDocblockAnnotationTest extends TestCase
{
    private const string CODE = 'laminas/redundant-docblock-annotation';

    public function testReportsRedundantDeclarationAnnotations(): void
    {
        [$exitCode, $output] = $this->analyze(__DIR__ . '/../analyzer/redundant-docblock-annotation.php');

        self::assertSame(1, $exitCode, 'Mago analyze failed:' . "\n" . $output);
        self::assertSame(20, substr_count($output, 'warning[' . self::CODE . ']'), $output);
        self::assertSame(8, substr_count($output, 'Redundant @param annotation'), $output);
        self::assertSame(8, substr_count($output, 'Redundant @return annotation'), $output);
        self::assertSame(4, substr_count($output, 'Redundant @var annotation'), $output);

        self::assertStringContainsString('parameter $a.', $output);
        self::assertStringContainsString('parameter $x.', $output);
        self::assertStringContainsString('parameter $promoted.', $output);
        self::assertStringContainsString('property $simple.', $output);
        self::assertStringContainsString('property $union.', $output);
        self::assertStringContainsString('property $nullableProperty.', $output);
        self::assertStringContainsString('property $traitProperty.', $output);

        self::assertStringNotContainsString('parameter $b.', $output);
        self::assertStringNotContainsString('parameter $y.', $output);
        self::assertStringNotContainsString('parameter $untyped.', $output);
        self::assertStringNotContainsString('parameter $refined.', $output);
        self::assertStringNotContainsString('property $narrow.', $output);
        self::assertStringNotContainsString('property $untyped.', $output);
        self::assertStringNotContainsString('property $promoted.', $output);
        self::assertSame(1, substr_count($output, 'property $traitProperty.'), $output);
    }

    public function testIgnoresRefinementsAndUntypedDeclarations(): void
    {
        [$exitCode, $output] = $this->analyze(__DIR__ . '/../analyzer/clean-docblocks.php');

        self::assertSame(0, $exitCode, 'Mago analyze reported unexpected issues:' . "\n" . $output);
        self::assertStringContainsString('No issues found.', $output);
    }

    /**
     * @return array{int, string}
     */
    private function analyze(string $fixture): array
    {
        $worker = realpath(__DIR__ . '/../corpus/worker.php');

        if ($worker === false) {
            throw new RuntimeException('Unable to resolve analyzer worker path.');
        }

        $phpBinary = str_replace('\\', '/', PHP_BINARY);
        $worker    = str_replace('\\', '/', $worker);
        $config    = <<<TOML
            version = "1.66.2"

            [analyzer]
            minimum-fail-level = "Warning"

            [extension-hosts.laminas]
            command = ["{$phpBinary}", "{$worker}"]
            TOML;

        $workspace = MagoTestHelper::createWorkspace($fixture, $config);

        try {
            return MagoTestHelper::run([
                '--workspace',
                $workspace,
                '--config',
                $workspace . '/mago.toml',
                'analyze',
                '--reporting-format=medium',
                '--minimum-report-level=warning',
                '--minimum-fail-level=warning',
                '--retain-code',
                self::CODE,
                'input.php',
            ]);
        } finally {
            MagoTestHelper::removeWorkspace($workspace);
        }
    }
}
