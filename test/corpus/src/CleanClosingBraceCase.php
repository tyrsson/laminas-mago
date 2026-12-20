<?php

declare(strict_types=1);

namespace Laminas\Corpus;

final class CleanClosingBraceClass
{
}

echo 'after class';

interface CleanClosingBraceInterface
{
}

trait CleanClosingBraceTrait
{
}

enum CleanClosingBraceEnum
{
}

function cleanClosingBraceFunction(): void
{
}

cleanClosingBraceFunction();

final class CleanClosingBraceMethods
{
    public function first(): void
    {
    }

    public function second(): void
    {
    }
}
