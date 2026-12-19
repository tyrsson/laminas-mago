<?php

declare(strict_types=1);

namespace Fixture;

class UnsortedTraits
{
    use TraitA;
    use TraitZ;
}

class CaseInsensitiveTraits
{
    use TraitA;
    use traitB;
}

class NamespacedTraits
{
    use Vendor\Alpha\TraitA;
    use Vendor\Zeta\TraitZ;
}

class ThreeWrongTraits
{
    use TraitA;
    use TraitB;
    use TraitC;
}

class AdaptedTraits
{
    use TraitA;
    use TraitZ {
        go as goZ;
    }
}

class CombinedTraits
{
    use TraitB;
    use TraitZ, TraitA {
        TraitZ::go insteadof TraitA;
    }
}

trait TraitUsingTraits
{
    use TraitA;
    use TraitB;
}

$anonymous = new class {
    use TraitA;
    use TraitC;
};

enum EnumWithUnsortedTraits
{
    use TraitZ;
    use TraitA;

    case One;
}
