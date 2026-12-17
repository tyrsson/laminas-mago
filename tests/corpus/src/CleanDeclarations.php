<?php

declare(strict_types=1);

namespace Laminas\Corpus;

final class CleanDeclarations
{
    public const LABEL = 'label';
    protected const COUNT = 1;
    private const FLAG = true;

    public string $name;
    protected static int $count = 0;
    private readonly string $id;

    public function __construct(string $id)
    {
        $this->id = $id;
    }

    public static function create(): void
    {
    }

    protected function helper(): void
    {
    }

    private function hidden(): void
    {
    }
}
