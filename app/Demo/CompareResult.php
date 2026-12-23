<?php

declare(strict_types=1);

namespace App\Demo;

use libphonenumber\MatchType;

final class CompareResult
{
    /**
     * @param string $code PHP source that performs the comparison
     */
    public function __construct(
        public readonly CompareInput $input,
        public readonly string $code,
        public readonly MatchType $match,
    ) {}

    /**
     * Every answer isNumberMatch() can give, from most alike to least.
     *
     * @return list<MatchType>
     */
    public static function answers(): array
    {
        return array_reverse(MatchType::cases());
    }

    /**
     * What an answer means.
     */
    public static function meaning(MatchType $match): string
    {
        return match ($match) {
            MatchType::EXACT_MATCH => 'The country code, national number and any extension are all the same.',
            MatchType::NSN_MATCH => 'The national numbers and extensions are the same, and at least one of the two was written without a country code.',
            MatchType::SHORT_NSN_MATCH => 'One number could be a shorter way of writing the other: a local number against a full one, or the same number with and without an extension.',
            MatchType::NO_MATCH => 'These are different numbers.',
            MatchType::NOT_A_NUMBER => 'At least one of the two could not be read as a phone number.',
        };
    }
}
