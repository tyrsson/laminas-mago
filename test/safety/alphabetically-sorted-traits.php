<?php

declare(strict_types=1);

namespace Fixture\Safety;

class SameLineTraits
{
    use TraitZ; use TraitA;
}

class InterleavedCommentedTraits
{
    use TraitZ;
    public int $x = 1;
    // about alpha
    use TraitA;
}

class LeadingCommentTraits
{
    // about zeta
    use TraitZ;
    public int $x = 1;
    use TraitA;
}
