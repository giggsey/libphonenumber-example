<?php

declare(strict_types=1);

namespace App\Report;

use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * A phone number shown as a link that looks it up in the demo.
 */
final class NumberLink
{
    /**
     * @param string $text What to show
     * @param string $number What to look up
     * @param string|null $region The default region to look it up with, for numbers written nationally
     */
    public function __construct(
        public readonly string $text,
        public readonly string $number,
        public readonly ?string $region = null,
    ) {}

    /**
     * A link to a full number, or null when the library had no number to give.
     */
    public static function to(?PhoneNumber $number, PhoneNumberUtil $phoneUtil): ?self
    {
        if ($number === null) {
            return null;
        }

        return new self(
            $phoneUtil->format($number, PhoneNumberFormat::INTERNATIONAL),
            $phoneUtil->format($number, PhoneNumberFormat::E164),
        );
    }

    /**
     * @return array<string, string>
     */
    public function query(): array
    {
        return ['phonenumber' => $this->number, 'country' => $this->region ?? ''];
    }
}
