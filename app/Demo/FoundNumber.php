<?php

declare(strict_types=1);

namespace App\Demo;

use libphonenumber\PhoneNumberType;

/**
 * One phone number found in a text.
 */
final class FoundNumber
{
    /**
     * @param int $start Position of the first character of the match, counted in characters
     * @param int $end Position just past the last character of the match
     * @param string $rawString The matched text, exactly as it appeared
     */
    public function __construct(
        public readonly int $start,
        public readonly int $end,
        public readonly string $rawString,
        public readonly string $e164,
        public readonly string $international,
        public readonly PhoneNumberType $type,
        public readonly ?string $regionCode,
    ) {}
}
