<?php

declare(strict_types=1);

namespace Laminas\Corpus;

enum CleanEnumCaseNaming: string
{
    case Hearts = 'H';
    case Diamonds = 'D';
    case ClubSpades = 'C';
}

enum CleanUnitEnumCaseNaming
{
    case Draft;
    case Published;
}
