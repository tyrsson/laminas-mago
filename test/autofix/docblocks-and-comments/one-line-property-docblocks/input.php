<?php

declare(strict_types=1);

namespace Fixture;

final class OneLinePropertyDocblocks
{
    /**
     * @var string
     */
    private string $name = '';

    /**
     *
     * @var int
     *
     */
    private int $count = 0;

    /**
     * @var string
     */
    #[FixtureAttribute]
    private string $attributed = '';

    /**
     * @var string
     */
    private static string $static = '';

    /**
     * @internal
     */
    private string $internal = '';

    /**
     * @var string
     */
    private const NAME = '';

    /**
     * Property description.
     *
     * @var string
     */
    private string $described = '';

    /**
     * Property description only.
     */
    private string $descriptionOnly = '';

    /**
     * @var string
     * @var int
     */
    private string $compound = '';

    /** @var string */
    private string $already = '';

    /**
     * @var string
     */
    public function method(): string
    {
        return $this->name;
    }

    public function local(): void
    {
        /**
         * @var string $local
         */
        $local = $this->name;
        echo $local;
    }
}
