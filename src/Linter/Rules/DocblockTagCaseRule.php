<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\TriviaKind;

use function preg_match;
use function sprintf;
use function strlen;
use function strpos;
use function strspn;
use function strtolower;
use function substr;

final class DocblockTagCaseRule implements Rule
{
    /** @var array<string, string> */
    private const array TAGS = [
        // PHPDoc tags.
        '@api'            => '@api',
        '@author'         => '@author',
        '@category'       => '@category',
        '@copyright'      => '@copyright',
        '@deprecated'     => '@deprecated',
        '@example'        => '@example',
        '@filesource'     => '@filesource',
        '@global'         => '@global',
        '@ignore'         => '@ignore',
        '@inheritdoc'     => '@inheritDoc',
        '@internal'       => '@internal',
        '@license'        => '@license',
        '@link'           => '@link',
        '@method'         => '@method',
        '@package'        => '@package',
        '@param'          => '@param',
        '@property'       => '@property',
        '@property-read'  => '@property-read',
        '@property-write' => '@property-write',
        '@return'         => '@return',
        '@see'            => '@see',
        '@since'          => '@since',
        '@source'         => '@source',
        '@subpackage'     => '@subpackage',
        '@throws'         => '@throws',
        '@todo'           => '@todo',
        '@uses'           => '@uses',
        '@used-by'        => '@used-by',
        '@var'            => '@var',
        '@version'        => '@version',
        // PHPUnit annotations.
        '@after'                          => '@after',
        '@afterclass'                     => '@afterClass',
        '@backupglobals'                  => '@backupGlobals',
        '@backupstaticattributes'         => '@backupStaticAttributes',
        '@before'                         => '@before',
        '@beforeclass'                    => '@beforeClass',
        '@codecoverageignore'             => '@codeCoverageIgnore',
        '@codecoverageignorestart'        => '@codeCoverageIgnoreStart',
        '@codecoverageignoreend'          => '@codeCoverageIgnoreEnd',
        '@covers'                         => '@covers',
        '@coversdefaultclass'             => '@coversDefaultClass',
        '@coversnothing'                  => '@coversNothing',
        '@dataprovider'                   => '@dataProvider',
        '@depends'                        => '@depends',
        '@expectedexception'              => '@expectedException',
        '@expectedexceptioncode'          => '@expectedExceptionCode',
        '@expectedexceptionmessage'       => '@expectedExceptionMessage',
        '@expectedexceptionmessageregexp' => '@expectedExceptionMessageRegExp',
        '@group'                          => '@group',
        '@large'                          => '@large',
        '@medium'                         => '@medium',
        '@preserveglobalstate'            => '@preserveGlobalState',
        '@requires'                       => '@requires',
        '@runtestsinseparateprocesses'    => '@runTestsInSeparateProcesses',
        '@runinseparateprocess'           => '@runInSeparateProcess',
        '@small'                          => '@small',
        '@test'                           => '@test',
        '@testdox'                        => '@testdox',
        '@ticket'                         => '@ticket',
    ];

    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/docblock-tag-case',
            name: 'Docblock tag case',
            description: 'Requires PHPDoc and PHPUnit docblock tags to use their canonical case.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    public function lint(LintContext $context): void
    {
        $contents = $context->file->contents;

        foreach ($context->file->getTrivia() as $trivia) {
            if ($trivia->kind !== TriviaKind::DocBlockComment) {
                continue;
            }

            $text = substr($contents, $trivia->span->start, $trivia->span->length());

            $this->lintDocblock($context, $text, $trivia->span->start);
        }
    }

    private function lintDocblock(LintContext $context, string $text, int $baseOffset): void
    {
        $length    = strlen($text);
        $lineStart = 0;

        while ($lineStart < $length) {
            $newline = strpos($text, "\n", $lineStart);
            $lineEnd = $newline === false ? $length : $newline;

            $this->lintLine($context, $text, $baseOffset, $lineStart, $lineEnd);

            if ($newline === false) {
                return;
            }

            $lineStart = $newline + 1;
        }
    }

    private function lintLine(
        LintContext $context,
        string $text,
        int $baseOffset,
        int $lineStart,
        int $lineEnd,
    ): void {
        $line     = substr($text, $lineStart, $lineEnd - $lineStart);
        $length   = strlen($line);
        $position = strspn($line, " \t");

        if ($position >= $length || substr($line, $position, 2) === '*/') {
            return;
        }

        if (substr($line, $position, 3) === '/**') {
            $position += 3;
        } elseif ($line[$position] === '*') {
            $position += 1;
        }

        $position += strspn($line, " \t", $position);

        if ($position >= $length || $line[$position] !== '@') {
            return;
        }

        $matches = [];

        if (preg_match('/^@[A-Za-z][A-Za-z0-9-]*/', substr($line, $position), $matches) !== 1) {
            return;
        }

        $tag       = $matches[0];
        $canonical = self::TAGS[strtolower($tag)] ?? null;

        if ($canonical === null || $canonical === $tag) {
            return;
        }

        $span = new Span($baseOffset + $lineStart + $position, $baseOffset + $lineStart + $position + strlen($tag));

        $context->report(
            Issue::new(sprintf('Invalid case tag. Expected "%s", but found "%s"', $canonical, $tag), $span)
                ->withHelp('Replace ' . $tag . ' with ' . $canonical . '.')
                ->withEdit(TextEdit::replace($span, $canonical)),
        );
    }
}
