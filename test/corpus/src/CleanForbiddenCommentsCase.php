<?php

declare(strict_types=1);

namespace Laminas\Corpus;

final class CleanForbiddenCommentsCase
{
    /**
     * Describes the behavior of the class.
     *
     * @param string $value
     * @return string
     */
    public function documented(string $value): string
    {
        // private constructor.
        // protected constructor.
        // static deconstructor.
        // Created by Jane Doe
        // User: jsmith extra
        // Value getter
        // Class
        return $value;
    }
}
