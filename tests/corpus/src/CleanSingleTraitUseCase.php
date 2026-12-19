<?php

declare(strict_types=1);

namespace Laminas\Corpus;

class SingleTraitUses
{
    use TraitA;
    use TraitB;
}

class CombinedWithAdaptation
{
    use TraitZ, TraitA {
        TraitZ::go insteadof TraitA;
        TraitA::go as goA;
    }
}

trait SingleTraitUseInTrait
{
    use TraitA;
}

$anonymous = new class {
    use TraitA;
};

enum EnumWithSingleTraitUse
{
    use TraitA;

    case One;
}
