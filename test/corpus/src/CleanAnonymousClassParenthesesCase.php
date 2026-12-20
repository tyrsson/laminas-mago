<?php

declare(strict_types=1);

namespace Laminas\Corpus;

final class CleanAnonymousClassParenthesesCase
{
    public function run(int $value): array
    {
        return [
            new class {},
            new class($value) {},
        ];
    }
}
