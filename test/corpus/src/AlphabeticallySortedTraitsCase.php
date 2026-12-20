<?php

declare(strict_types=1);

namespace Laminas\Corpus;

class UnsortedTraits
{
    use TraitZ;
    // @mago-expect lint:laminas/alphabetically-sorted-traits
    use TraitA;
}

class CaseInsensitiveTraits
{
    use traitB;
    // @mago-expect lint:laminas/alphabetically-sorted-traits
    use TraitA;
}

class NamespacedTraits
{
    use Vendor\Zeta\TraitZ;
    // @mago-expect lint:laminas/alphabetically-sorted-traits
    use Vendor\Alpha\TraitA;
}

class ThreeWrongTraits
{
    use TraitC;
    // @mago-expect lint:laminas/alphabetically-sorted-traits
    use TraitB;
    use TraitA;
}

class AdaptedTraits
{
    use TraitZ {
        go as goZ;
    }
    // @mago-expect lint:laminas/alphabetically-sorted-traits
    use TraitA;
}

class CombinedTraits
{
    use TraitZ, TraitA {
        TraitZ::go insteadof TraitA;
    }
    // @mago-expect lint:laminas/alphabetically-sorted-traits
    use TraitB;
}

class InterleavedTraits
{
    use TraitZ;
    public int $x = 1;
    // @mago-expect lint:laminas/alphabetically-sorted-traits
    use TraitA;
}

class SortedInterleavedTraits
{
    use TraitA;
    public int $x = 1;
    // @mago-expect lint:laminas/alphabetically-sorted-traits
    use TraitZ;
}

// @mago-expect lint:laminas/alphabetically-sorted-traits
class SameLineTraits
{
    use TraitZ; use TraitA;
}

class InterleavedCommentedTraits
{
    use TraitZ;
    public int $x = 1;
    // about alpha
    // @mago-expect lint:laminas/alphabetically-sorted-traits
    use TraitA;
}

trait TraitUsingTraits
{
    use TraitB;
    // @mago-expect lint:laminas/alphabetically-sorted-traits
    use TraitA;
}

$anonymous = new class {
    use TraitC;
    // @mago-expect lint:laminas/alphabetically-sorted-traits
    use TraitA;
};
