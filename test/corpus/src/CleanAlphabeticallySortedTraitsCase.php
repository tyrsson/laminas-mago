<?php

declare(strict_types=1);

namespace Laminas\Corpus;

class SortedTraits
{
    use TraitA;
    use TraitZ;

    public function run(): void
    {
    }
}

class SortedNamespacedTraits
{
    use Vendor\Alpha\TraitA;
    use Vendor\Zeta\TraitZ;
}

class PrefixComparison
{
    use Alpha\Beta;
    use Alpha2\Beta;
}

class SortedCombinedTraits
{
    use TraitA, TraitZ {
        TraitA::go insteadof TraitZ;
    }
    use TraitB;
}

enum EnumWithUnsortedTraits
{
    use TraitZ;
    use TraitA;

    case One;
}
