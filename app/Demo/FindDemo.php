<?php

declare(strict_types=1);

namespace App\Demo;

use libphonenumber\Leniency;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

use function App\View\php;

/**
 * Finds the phone numbers in a piece of text with PhoneNumberUtil::findNumbers().
 */
final class FindDemo
{
    /**
     * The most matches reported for one text.
     */
    public const MAX_MATCHES = 50;

    public function __construct(private readonly PhoneNumberUtil $phoneUtil) {}

    public function run(FindInput $input): FindResult
    {
        // How strict to be about what counts as a number, from most to least forgiving
        $leniency = match ($input->leniency) {
            'POSSIBLE' => Leniency::POSSIBLE(),
            'STRICT_GROUPING' => Leniency::STRICT_GROUPING(),
            'EXACT_GROUPING' => Leniency::EXACT_GROUPING(),
            default => Leniency::VALID(),
        };

        $code = '$matches = $phoneUtil->findNumbers('
            . php($input->text) . ', ' . php($input->defaultRegion) . ', Leniency::' . $input->leniency . '());';

        $matches = [];
        $truncated = false;

        // findNumbers() returns an iterator that looks for the next number as it is advanced
        foreach ($this->phoneUtil->findNumbers($input->text, $input->defaultRegion, $leniency) as $match) {
            if (count($matches) === self::MAX_MATCHES) {
                $truncated = true;
                break;
            }

            if ($match === null) {
                // What the iterator may hand over once it has run out, going by its signature
                break;
            }

            $number = $match->number();

            $matches[] = new FoundNumber(
                $match->start(),
                $match->end(),
                $match->rawString(),
                $this->phoneUtil->format($number, PhoneNumberFormat::E164),
                $this->phoneUtil->format($number, PhoneNumberFormat::INTERNATIONAL),
                $this->phoneUtil->getNumberType($number),
                $this->phoneUtil->getRegionCodeForNumber($number),
            );
        }

        return new FindResult($input, $code, $matches, $truncated);
    }
}
