<?php

declare(strict_types=1);

namespace Laminas\Corpus;

// @mago-expect lint:laminas/no-forbidden-docblock-annotations(3)
final class ForbiddenDocblockAnnotationsCase
{
    /** @author Jane Doe */
    private string $author = '';

    /**
     * @package Corpus
     * @api
     */
    public function forbidden(): void
    {
    }
}
