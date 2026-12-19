<?php

declare(strict_types=1);

namespace Fixture\Edge;

class InterleavedTraits
{
    use TraitA;
    public int $x = 1;
    use TraitZ;
}

class CommentedTraits
{
    use TraitA; // trailing z
    // keep me
    use TraitZ;
}
