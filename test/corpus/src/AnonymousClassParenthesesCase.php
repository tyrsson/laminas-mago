<?php

declare(strict_types=1);

namespace Laminas\Corpus;

// @mago-expect lint:laminas/anonymous-class-parentheses(4)
final class AnonymousClassParenthesesCase
{
    public function run(int $value): array
    {
        return [
            new class() {},
            new class () {},
            new class(){},
            new class(/* comment */) {},
            new class {},
            new class($value) {},
        ];
    }
}
