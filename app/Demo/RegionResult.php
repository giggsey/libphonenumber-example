<?php

declare(strict_types=1);

namespace App\Demo;

use App\Report\NumberLink;
use App\Report\Section;

/**
 * What the library knows about phone numbers in one region.
 */
final class RegionResult
{
    /**
     * @param string $regionCode Two letters, such as "GB"
     * @param int $callingCode What a number from the region starts with after the "+"
     * @param array<string, string> $sharedWith The other regions with that calling code, code => name
     * @param string|null $nationalPrefix What is dialled before a number within the region, if anything
     * @param NumberLink|null $example A number to look at, if the library has one
     * @param list<Section> $sections The calls that say all this, and more
     */
    public function __construct(
        public readonly string $regionCode,
        public readonly string $name,
        public readonly int $callingCode,
        public readonly array $sharedWith,
        public readonly ?string $nationalPrefix,
        public readonly ?NumberLink $example,
        public readonly array $sections,
    ) {}
}
