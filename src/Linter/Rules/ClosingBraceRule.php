<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Linter\Rules;

use Laminas\MagoExtension\Linter\Source;
use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;

use function max;
use function min;
use function str_repeat;
use function strrpos;
use function substr;
use function substr_replace;
use function trim;

final class ClosingBraceRule implements Rule
{
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'laminas/closing-brace',
            name: 'Closing brace',
            description: 'Disallows statements after class-like, function, and method closing braces on the same line.',
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: [
                NodeKind::Class_,
                NodeKind::Interface,
                NodeKind::Trait,
                NodeKind::Enum,
                NodeKind::Function,
                NodeKind::Method,
            ],
        );
    }

    public function lint(LintContext $context): void
    {
        $file      = $context->file;
        $contents  = $file->contents;
        $node      = $context->node;
        $text      = $file->getText($node);
        $closingAt = strrpos($text, '}');

        if ($closingAt === false) {
            return;
        }

        $braceOffset = $node->span->start + $closingAt;
        $source      = new Source($contents);
        $lineEnd     = $source->lineEnd($braceOffset);
        $afterStart  = $braceOffset + 1;
        $after       = substr($contents, $afterStart, $lineEnd - $afterStart);

        if (trim($after) === '') {
            return;
        }

        $masked = $after;

        foreach ($file->getTrivia() as $comment) {
            if ($comment->span->end <= $afterStart || $comment->span->start >= $lineEnd) {
                continue;
            }

            $start  = max($comment->span->start, $afterStart);
            $end    = min($comment->span->end, $lineEnd);
            $length = $end - $start;

            if ($length <= 0) {
                continue;
            }

            $masked = substr_replace($masked, str_repeat(' ', $length), $start - $afterStart, $length);
        }

        if (trim($masked) === '') {
            return;
        }

        $context->report(
            Issue::new(
                'Closing brace must not be followed by a comment or statement on the same line.',
                new Span($braceOffset, $braceOffset + 1),
            )->withHelp('Move the content after the closing brace onto its own line.'),
        );
    }
}
