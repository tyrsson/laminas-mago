<?php

declare(strict_types=1);

namespace Fixture;

final class ChainExample
{
    public function run(string $value): string
    {
        return $this
            ->first($value)
            ->second('a')
            ->third('b');
    }

    private function first(string $value): self
    {
        return $this;
    }

    private function second(string $value): self
    {
        return $this;
    }

    private function third(string $value): string
    {
        return $value;
    }
}
