<?php

declare(strict_types=1);

namespace Laminas\Corpus;

final class ElseIfCase
{
    public function choose(int $value): string
    {
        if ($value === 1) {
            return 'one';
        // @mago-expect lint:laminas/elseif-keyword
        } else if ($value === 2) {
            return 'two';
        }

        return 'other';
    }
}
