<?php

declare(strict_types=1);

namespace Fixture;

class CombinedTraits
{
    use TraitZ;
    use TraitA;
}

class ThreeTraits
{
    use TraitZ;
    use TraitA;
    use TraitB;
}

class MultilineTraits
{
    use TraitZ;
    use TraitA;
}

trait TraitUsesCombinedTraits
{
    use TraitB;
    use TraitA;
}

$anonymous = new class {
    use TraitC;
    use TraitA;
};

enum EnumCombinedTraits
{
    use TraitZ;
    use TraitA;

    case One;
}

class SpacedTraits
{
    use TraitZ ;
    use TraitA ;
}

class AdaptationBlock
{
    use TraitZ, TraitA {
        TraitZ::go insteadof TraitA;
    }
}
