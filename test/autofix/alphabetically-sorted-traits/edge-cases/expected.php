<?php

declare(strict_types=1);

namespace Fixture\Edge;

class InterleavedTraits
{
    use TraitA;
    use TraitZ;

    public int $x = 1;
}

class SortedInterleavedTraits
{
    use TraitA;
    use TraitZ;

    public int $x = 1;
}

class CommentedTraits
{
    use TraitA; // trailing z
    // keep me
    use TraitZ;
}
