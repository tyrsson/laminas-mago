<?php

declare(strict_types=1);

namespace Fixture;

class CombinedTraits
{
    use TraitZ, TraitA;
}

class ThreeTraits
{
    use TraitZ, TraitA, TraitB;
}

class MultilineTraits
{
    use TraitZ,
        TraitA;
}

trait TraitUsesCombinedTraits
{
    use TraitB, TraitA;
}

$anonymous = new class {
    use TraitC, TraitA;
};

enum EnumCombinedTraits
{
    use TraitZ, TraitA;

    case One;
}

class SpacedTraits
{
    use TraitZ ,  TraitA ;
}

class AdaptationBlock
{
    use TraitZ, TraitA {
        TraitZ::go insteadof TraitA;
    }
}
