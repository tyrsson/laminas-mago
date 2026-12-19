<?php

declare(strict_types=1);

namespace Laminas\Corpus;

class CombinedTraits
{
    // @mago-expect lint:laminas/single-trait-use
    use TraitZ, TraitA;
}

class ThreeTraits
{
    // @mago-expect lint:laminas/single-trait-use
    use TraitZ, TraitA, TraitB;
}

class MultilineTraits
{
    // @mago-expect lint:laminas/single-trait-use
    use TraitZ,
        TraitA;
}

trait TraitUsesCombinedTraits
{
    // @mago-expect lint:laminas/single-trait-use
    use TraitB, TraitA;
}

$anonymous = new class {
    // @mago-expect lint:laminas/single-trait-use
    use TraitC, TraitA;
};

enum EnumCombinedTraits
{
    // @mago-expect lint:laminas/single-trait-use
    use TraitZ, TraitA;

    case One;
}
