<?php

declare(strict_types=1);

namespace App\Demo;

/**
 * The headline facts about a parsed number, in plain language.
 */
final class Summary
{
    /**
     * @param string $headline The number as it is best written out
     * @param string $e164 The number in E.164, the form to store and to copy
     * @param string $explanation A sentence qualifying the verdict
     * @param string $type The kind of line, e.g. "Mobile", or an empty string if unknown
     * @param string|null $regionCode Where the number is from, if that can be told
     * @param string $location Place name from the geocoder, possibly empty
     * @param string $carrier Network the number was originally allocated to, possibly empty
     * @param list<string> $timeZones IANA time zone names, empty if unknown
     */
    public function __construct(
        public readonly string $headline,
        public readonly string $e164,
        public readonly Verdict $verdict,
        public readonly string $explanation,
        public readonly string $type,
        public readonly int $countryCode,
        public readonly ?string $regionCode,
        public readonly string $regionName,
        public readonly string $location,
        public readonly string $carrier,
        public readonly array $timeZones,
    ) {}
}
