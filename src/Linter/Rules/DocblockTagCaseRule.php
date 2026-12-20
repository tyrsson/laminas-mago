<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Laminas\MagoExtension\Linter\DocblockLines;
use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\TriviaKind;

use function sprintf;
use function strlen;
use function strspn;
use function strtolower;
use function substr;

final class DocblockTagCaseRule implements Rule
{
    private readonly DocblockLines $docblockLines;

    public function __construct()
    {
        $this->docblockLines = new DocblockLines();
    }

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
        foreach ($this->docblockLines->parse($text, $baseOffset) as $line) {
            $content    = $line['content'];
            $indent     = strspn($content, " \t");
            $trimmed    = substr($content, $indent);
            $annotation = DocblockLines::annotationName($trimmed);

            if ($annotation === null) {
                continue;
            }

            $tag       = $annotation['name'];
            $canonical = self::TAGS[strtolower($tag)] ?? null;

            if ($canonical === null || $canonical === $tag) {
                continue;
            }

            $position = $line['contentStart'] + $indent;
            $span     = new Span($position, $position + strlen($tag));

            $context->report(
                Issue::new(sprintf('Invalid case tag. Expected "%s", but found "%s"', $canonical, $tag), $span)
                    ->withHelp('Replace ' . $tag . ' with ' . $canonical . '.')
                    ->withEdit(TextEdit::replace($span, $canonical)),
            );
        }
    }
}
