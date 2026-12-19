<?php

declare(strict_types=1);

namespace Fixture;

function choose(int $value): string
{
    if ($value === 1) {
        return 'one';
    } else if ($value === 2) {
        return 'two';
    } else if ($value === 3) {
        return 'three';
    } else {
        return 'other';
    }
}

function chooseUpper(int $value): string
{
    if ($value === 1) {
        return 'one';
    } ELSE IF ($value === 2) {
        return 'two';
    }

    return 'other';
}
