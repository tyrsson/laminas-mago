<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tools\StandardCompare;

final class PhpcsFinding
{
    public function __construct(
        public readonly string $file,
        public readonly int $line,
        public readonly int $column,
        public readonly string $source,
        public readonly string $message,
        public readonly string $type,
        public readonly bool $fixable,
    ) {}

    public function fileAndSourceKey(): string
    {
        return $this->file . '|' . $this->source;
    }
}
