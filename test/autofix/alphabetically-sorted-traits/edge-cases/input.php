<?php

declare(strict_types=1);

namespace Fixture\Edge;

class InterleavedTraits
{
    use TraitZ;
    public int $x = 1;
    use TraitA;
}

class SortedInterleavedTraits
{
    use TraitA;
    public int $x = 1;
    use TraitZ;
}

class CommentedTraits
{
    use TraitZ; // trailing z
    // keep me
    use TraitA;
}
