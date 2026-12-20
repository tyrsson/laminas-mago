<?php

declare(strict_types=1);

namespace Laminas\Corpus;

// @mago-expect lint:laminas/inline-doc-comment-declaration(5)
final class InlineDocCommentDeclarationCase
{
    public function run(): void
    {
        /** @var string */
        $value = 'value';

        /** @var $items string[] */
        $items = [];

        /* @var string $label */
        $label = 'label';

        /** @var int $missing */
        $other = 1;

        /** @var string $noAssignment */
        $noAssignment .= 'suffix';
    }
}
