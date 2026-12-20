<?php

declare(strict_types=1);

namespace Laminas\Corpus;

enum EnumCaseNaming: string
{
    case Hearts = 'H';
    // @mago-expect lint:laminas/enum-case-pascal-case
    case diamonds = 'D';
    // @mago-expect lint:laminas/enum-case-pascal-case
    case Club_Spades = 'C';
}

enum EntityCaseNaming
{
    // @mago-expect lint:laminas/enum-case-pascal-case
    case lower;
}
