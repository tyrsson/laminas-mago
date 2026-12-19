<?php

declare(strict_types=1);

namespace Fixture;

class VarProperties
{
    var string $typed;
    var $untyped = 'value';
    var int $first = 1, $second = 2;
}
