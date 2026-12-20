<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tests;

use Laminas\MagoExtension\Tests\TestAsset\MagoTestHelper;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function file_get_contents;
use function realpath;
use function str_replace;

use const DIRECTORY_SEPARATOR;

final class CommentRuleOverlapTest extends TestCase
{
    private const string FIXTURE = __DIR__ . '/../overlap/docblock.php';

    private const string CONFIG = __DIR__ . '/../../mago.toml';

    public function testCommentAutofixCoexistsWithValidDocblock(): void
    {
        $workspace = MagoTestHelper::createWorkspace(self::FIXTURE);
        $config    = realpath(self::CONFIG);
        $config    = str_replace('\\', '/', $config === false ? self::CONFIG : $config);

        try {
            [$fixExitCode, $fixOutput] = MagoTestHelper::run([
                '--workspace',
                $workspace,
                '--config',
                $config,
                'lint',
                'input.php',
                '--only',
                'laminas/allow-only-well-formed-comments',
                '--fix',
            ]);

            self::assertSame(0, $fixExitCode, 'Comment autofix failed:' . "\n" . $fixOutput);

            $fixed = file_get_contents($workspace . DIRECTORY_SEPARATOR . 'input.php');

            if ($fixed === false) {
                throw new RuntimeException('Unable to read fixed overlap fixture.');
            }

            self::assertStringContainsString(
                "     * Property description.\n     *\n     * trailing property comment",
                $fixed,
            );
            self::assertStringContainsString('For more information, {@see https://example.com', $fixed);

            [$extensionExitCode, $extensionOutput] = MagoTestHelper::run([
                '--workspace',
                $workspace,
                '--config',
                $config,
                'lint',
                'input.php',
                '--only',
                'laminas/allow-only-well-formed-comments',
                '--reporting-format=medium',
            ]);

            self::assertSame(0, $extensionExitCode, 'Comment rule still reports issues:' . "\n" . $extensionOutput);

            [, $docblockOutput] = MagoTestHelper::run([
                '--workspace',
                $workspace,
                '--config',
                $config,
                'lint',
                'input.php',
                '--only',
                'valid-docblock',
                '--reporting-format=medium',
            ]);

            self::assertStringContainsString('note[valid-docblock]', $docblockOutput);
            self::assertStringContainsString('Unclosed inline tag', $docblockOutput);
        } finally {
            MagoTestHelper::removeWorkspace($workspace);
        }
    }
}
