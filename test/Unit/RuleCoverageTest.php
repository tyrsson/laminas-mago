<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tests;

use Laminas\MagoExtension\LaminasExtension;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function array_keys;
use function count;
use function dirname;
use function file_get_contents;
use function glob;
use function is_dir;
use function preg_match_all;
use function sort;
use function strlen;
use function substr;
use function trim;

use const GLOB_ONLYDIR;
use const PREG_SET_ORDER;

final class RuleCoverageTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../..';

    private const string MANIFEST = self::ROOT . '/docs/v1/research/rule-coverage.md';

    public function testRuleCoverageManifestMatchesRegisteredRules(): void
    {
        $registered = [];

        foreach (LaminasExtension::create()->linterRules as $rule) {
            $definition                    = $rule->getDefinition();
            $registered[$definition->code] = $definition->name;
        }

        $manifest = file_get_contents(self::MANIFEST);

        if ($manifest === false) {
            throw new RuntimeException('Unable to read rule coverage manifest.');
        }

        $rows = [];

        preg_match_all(
            '/^\| `(laminas\/[a-z0-9-]+)` \| ([^|]+) \| ([^|]+) \| ([^|]+) \|$/m',
            $manifest,
            $rows,
            PREG_SET_ORDER,
        );

        $documented = [];

        foreach ($rows as $row) {
            $code                = $row[1];
            $documented[$code]   = true;
            $corpusCell          = $row[3];
            $autofixCell         = trim($row[4]);
            $slug                = substr($code, strlen('laminas/'));
            $expectedAutofixPath = 'test/autofix/' . $slug;
            $actualAutofixExists = is_dir(self::ROOT . '/' . $expectedAutofixPath);
            $corpusFiles         = [];
            $autofixPaths        = [];

            self::assertArrayHasKey($code, $registered, 'Manifest contains unregistered rule ' . $code . '.');

            preg_match_all('/`(test\/corpus\/src\/[^`]+)`/', $corpusCell, $corpusMatches);

            foreach ($corpusMatches[1] as $path) {
                $fullPath = self::ROOT . '/' . $path;
                self::assertFileExists($fullPath, 'Manifest corpus fixture is missing: ' . $path);
                $contents = file_get_contents($fullPath);
                self::assertIsString($contents);
                self::assertStringContainsString(
                    'lint:' . $code,
                    $contents,
                    'Corpus fixture ' . $path . ' does not expect ' . $code . '.',
                );
                $corpusFiles[] = $path;
            }

            self::assertGreaterThan(0, count($corpusFiles), 'Manifest rule ' . $code . ' has no corpus fixture.');

            preg_match_all('/`(test\/autofix\/[^`]+)`/', $autofixCell, $autofixMatches);

            foreach ($autofixMatches[1] as $path) {
                self::assertDirectoryExists(self::ROOT . '/' . $path, 'Manifest autofix fixture is missing: ' . $path);
                $autofixPaths[] = $path;
            }

            if ($actualAutofixExists) {
                self::assertSame(
                    [$expectedAutofixPath],
                    $autofixPaths,
                    'Manifest autofix mapping is wrong for ' . $code . '.',
                );

                $inputs = glob(self::ROOT . '/' . $expectedAutofixPath . '/*/input.php');

                if ($inputs === false || count($inputs) === 0) {
                    throw new RuntimeException('Autofix fixture has no inputs: ' . $expectedAutofixPath);
                }

                foreach ($inputs as $input) {
                    self::assertFileExists(
                        dirname($input) . '/expected.php',
                        'Missing expected output for autofix fixture ' . $input,
                    );
                }
            } else {
                self::assertSame(
                    [],
                    $autofixPaths,
                    'Manifest lists an autofix fixture that does not exist for ' . $code . '.',
                );
                self::assertSame('none', $autofixCell, 'Rule without autofix must be marked none: ' . $code . '.');
            }
        }

        $registeredCodes = array_keys($registered);
        $documentedCodes = array_keys($documented);
        sort($registeredCodes);
        sort($documentedCodes);

        self::assertSame($registeredCodes, $documentedCodes, 'Rule manifest and extension registrations differ.');
    }

    public function testCorpusExpectationsReferenceRegisteredRules(): void
    {
        $registered = [];

        foreach (LaminasExtension::create()->linterRules as $rule) {
            $registered[$rule->getDefinition()->code] = true;
        }

        $files = glob(self::ROOT . '/test/corpus/src/*.php');

        if ($files === false) {
            throw new RuntimeException('Unable to enumerate corpus fixtures.');
        }

        $covered = [];

        foreach ($files as $file) {
            $contents = file_get_contents($file);

            if ($contents === false) {
                throw new RuntimeException('Unable to read corpus fixture ' . $file . '.');
            }

            preg_match_all('/lint:(laminas\/[a-z0-9-]+)/', $contents, $matches);

            foreach ($matches[1] as $code) {
                self::assertArrayHasKey($code, $registered, 'Corpus expects unregistered rule ' . $code . '.');
                $covered[$code] = true;
            }
        }

        foreach (array_keys($registered) as $code) {
            self::assertArrayHasKey($code, $covered, 'Registered rule has no corpus expectation: ' . $code . '.');
        }

        $autofixDirectories = glob(self::ROOT . '/test/autofix/*', GLOB_ONLYDIR);

        if ($autofixDirectories === false) {
            throw new RuntimeException('Unable to enumerate autofix fixture directories.');
        }

        foreach ($autofixDirectories as $directory) {
            $code = 'laminas/' . substr($directory, strlen(self::ROOT . '/test/autofix/'));
            self::assertArrayHasKey($code, $registered, 'Autofix directory has no registered rule: ' . $code . '.');

            $inputs = glob($directory . '/*/input.php');

            if ($inputs === false || count($inputs) === 0) {
                throw new RuntimeException('Autofix directory has no fixtures: ' . $directory);
            }

            foreach ($inputs as $input) {
                self::assertFileExists(
                    dirname($input) . '/expected.php',
                    'Missing expected output for autofix fixture ' . $input,
                );
            }
        }
    }
}
