<?php

declare(strict_types=1);

namespace Laminas\Corpus;

// @mago-expect lint:laminas/closing-brace
final class ClosingBraceClass
{
} echo 'after class';

// @mago-expect lint:laminas/closing-brace
interface ClosingBraceInterface
{
} echo 'after interface';

// @mago-expect lint:laminas/closing-brace
trait ClosingBraceTrait
{
} echo 'after trait';

// @mago-expect lint:laminas/closing-brace
enum ClosingBraceEnum
{
} echo 'after enum';

// @mago-expect lint:laminas/closing-brace
function closingBraceFunction(): void
{
} closingBraceFunction();

final class ClosingBraceMethods
{
    // @mago-expect lint:laminas/closing-brace
    public function first(): void
    {
    } public function second(): void
    {
    }
}
