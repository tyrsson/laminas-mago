<?php

declare(strict_types=1);

namespace Laminas\Corpus;

final class CastSpacingCase
{
    public function toInt(mixed $value): int
    {
        // @mago-expect lint:laminas/no-whitespace-in-cast
        return ( int ) $value;
    }
}
