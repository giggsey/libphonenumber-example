<?php

declare(strict_types=1);

namespace App\Demo;

/**
 * How to dial a number from one particular region.
 */
final class DiallingRow
{
    public function __construct(
        public readonly string $regionCode,
        public readonly string $regionName,
        public readonly string $outOfCountry,
        public readonly string $mobileDialling,
    ) {}
}
