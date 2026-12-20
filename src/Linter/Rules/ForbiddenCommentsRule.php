<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Laminas\MagoExtension\Linter\CommentNormalizer;
use Laminas\MagoExtension\Linter\DocblockLines;
use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\TriviaKind;

use function in_array;
use function preg_match;
use function strlen;
use function strspn;
use function substr;
use function trim;

/**
 * Reports comments matching the Laminas forbidden comment patterns.
 *
 * @import-type Line from CommentNormalizer
 */
final class ForbiddenCommentsRule implements Rule
{
    /** @var list<string> */
    private const array FORBIDDEN_PATTERNS = [
        '~^(?:(?!private|protected|static)\S+ )?(?:con|de)structor\.\z~i',
        '~^Created by .+\.\z~i',
        '~^(User|Date|Time): \S+\z~i',
        '~^\S+ [gs]etter\.\z~i',
        '~^Class \S+\z~i',
    ];

    /** @var list<TriviaKind> */
    private const array COMMENT_KINDS = [
        TriviaKind::SingleLineComment,
        TriviaKind::HashComment,
        TriviaKind::MultiLineComment,
        TriviaKind::DocBlockComment,
    ];

    private readonly CommentNormalizer $commentNormalizer;

    public function __construct()
    {
        $this->commentNormalizer = new CommentNormalizer();
    }

    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/forbidden-comments',
            name: 'Forbidden comments',
            description: 'Disallows comment phrases forbidden by the Laminas coding standard.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    public function lint(LintContext $context): void
    {
        $contents = $context->file->contents;

        foreach ($context->file->getTrivia() as $trivia) {
            if (! in_array($trivia->kind, self::COMMENT_KINDS, true)) {
                continue;
            }

            $text = substr($contents, $trivia->span->start, $trivia->span->length());

            foreach ($this->commentNormalizer->lines($text, $trivia->span->start, $trivia->kind) as $line) {
                $content = trim($line['content']);

                if ($content === '') {
                    continue;
                }

                if ($trivia->kind === TriviaKind::DocBlockComment && DocblockLines::annotationName($content) !== null) {
                    break;
                }

                if (! $this->isForbidden($content)) {
                    continue;
                }

                $start = $line['start'] + strspn($line['content'], " \t");
                $span  = new Span($start, $start + strlen($content));

                $context->report(
                    Issue::new('Comment contains forbidden phrase "' . $content . '".', $span)->withHelp(
                        'Remove the forbidden comment or rewrite it to describe the code.',
                    ),
                );
            }
        }
    }

    private function isForbidden(string $content): bool
    {
        foreach (self::FORBIDDEN_PATTERNS as $pattern) {
            if (preg_match($pattern, $content) === 1) {
                return true;
            }
        }

        return false;
    }
}
