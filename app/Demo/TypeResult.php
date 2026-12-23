<?php

declare(strict_types=1);

namespace App\Demo;

use App\Report\Section;

/**
 * What AsYouTypeFormatter made of a number, key by key.
 */
final class TypeResult
{
    /**
     * @param string $code PHP source that does the same
     * @param string $formatted What the formatter showed after the last key
     * @param Section $keys One call for every key, and what it returned
     */
    public function __construct(
        public readonly TypeInput $input,
        public readonly string $code,
        public readonly string $formatted,
        public readonly Section $keys,
    ) {}
}
