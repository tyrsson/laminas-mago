<?php

declare(strict_types=1);

namespace Fixture;

class UnsortedTraits
{
    use TraitZ;
    use TraitA;
}

class CaseInsensitiveTraits
{
    use traitB;
    use TraitA;
}

class NamespacedTraits
{
    use Vendor\Zeta\TraitZ;
    use Vendor\Alpha\TraitA;
}

class ThreeWrongTraits
{
    use TraitC;
    use TraitB;
    use TraitA;
}

class AdaptedTraits
{
    use TraitZ {
        go as goZ;
    }
    use TraitA;
}

class CombinedTraits
{
    use TraitZ, TraitA {
        TraitZ::go insteadof TraitA;
    }
    use TraitB;
}

trait TraitUsingTraits
{
    use TraitB;
    use TraitA;
}

$anonymous = new class {
    use TraitC;
    use TraitA;
};

enum EnumWithUnsortedTraits
{
    use TraitZ;
    use TraitA;

    case One;
}
