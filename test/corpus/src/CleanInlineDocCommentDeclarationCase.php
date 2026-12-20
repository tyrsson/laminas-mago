<?php

declare(strict_types=1);

namespace Laminas\Corpus;

final class CleanInlineDocCommentDeclarationCase
{
    /** @var string */
    private string $property = 'value';

    /**
     * @param list<string> $items
     */
    public function run(array $items): void
    {
        /** @var string $value */
        $value = 'value';

        /** @var string $item */
        foreach ($items as $item) {
            /** @var string $item */
            $used = $item;
        }

        /** @var string $first */
        [$first] = $items;

        /** @var string $third */
        $third ??= 'default';

        /** @var string $current */
        while ($current = current($items)) {
            break;
        }

        /** @var string $local */
        static $local;

        /** @var callable(string): int $callback */
        $callback = static function (string $input): int {
            return 1;
        };
    }
}
