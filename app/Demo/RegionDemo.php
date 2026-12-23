<?php

declare(strict_types=1);

namespace App\Demo;

use App\Report\NumberLink;
use App\Report\Section;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\ShortNumberCost;
use libphonenumber\ShortNumberInfo;

use function App\View\php;

/**
 * Asks the library about a region rather than a number: its calling code, the kinds of number
 * it has with an example of each, and its short numbers.
 */
final class RegionDemo
{
    /**
     * The kinds of number that are dialled in full. The library also counts emergency numbers and
     * short codes among the types of a region, and has no examples of those to give here: they
     * are what ShortNumberInfo is for.
     */
    private const DIALLED_IN_FULL = [
        PhoneNumberType::FIXED_LINE,
        PhoneNumberType::MOBILE,
        PhoneNumberType::TOLL_FREE,
        PhoneNumberType::PREMIUM_RATE,
        PhoneNumberType::SHARED_COST,
        PhoneNumberType::VOIP,
        PhoneNumberType::PERSONAL_NUMBER,
        PhoneNumberType::PAGER,
        PhoneNumberType::UAN,
        PhoneNumberType::VOICEMAIL,
    ];

    /**
     * Numbers that reach the emergency services somewhere in the world, to try in the region
     */
    private const EMERGENCY_NUMBERS = ['112', '911', '999'];

    public function __construct(
        private readonly PhoneNumberUtil $phoneUtil,
        private readonly ShortNumberInfo $shortNumberInfo,
        private readonly Regions $regions,
    ) {}

    public static function create(): self
    {
        $phoneUtil = PhoneNumberUtil::getInstance();

        return new self($phoneUtil, ShortNumberInfo::getInstance(), new Regions($phoneUtil));
    }

    /**
     * @param string $region One that Regions::isSupported() says the library knows
     */
    public function run(string $region): RegionResult
    {
        $callingCode = $this->phoneUtil->getCountryCodeForRegion($region);
        $types = array_values($this->phoneUtil->getSupportedTypesForRegion($region));

        $sharedWith = [];
        foreach ($this->phoneUtil->getRegionCodesForCountryCode($callingCode) as $other) {
            if ($other !== $region) {
                $sharedWith[$other] = $this->regions->name($other);
            }
        }

        return new RegionResult(
            $region,
            $this->regions->name($region),
            $callingCode,
            $sharedWith,
            $this->phoneUtil->getNddPrefixForRegion($region, true),
            NumberLink::to($this->phoneUtil->getExampleNumber($region), $this->phoneUtil),
            [
                $this->facts($region, $callingCode, $types),
                $this->examples($region, $types),
                $this->shortNumbers($region),
            ],
        );
    }

    /**
     * @param list<PhoneNumberType> $types
     */
    private function facts(string $region, int $callingCode, array $types): Section
    {
        return (new Section('region', 'The region', 'PhoneNumberUtil', '$phoneUtil', '$phoneUtil = PhoneNumberUtil::getInstance();'))
            ->add('getCountryCodeForRegion', php($region), $callingCode)
            ->add('getRegionCodesForCountryCode', php($callingCode), $this->phoneUtil->getRegionCodesForCountryCode($callingCode))
            ->add(
                'getRegionCodeForCountryCode',
                php($callingCode),
                $this->phoneUtil->getRegionCodeForCountryCode($callingCode),
                'the main region for the calling code',
            )
            ->add(
                'getNddPrefixForRegion',
                php($region) . ', true',
                $this->phoneUtil->getNddPrefixForRegion($region, true),
                'dialled before a number within the region',
            )
            ->add('isNANPACountry', php($region), $this->phoneUtil->isNANPACountry($region), 'the North American Numbering Plan')
            ->add('isMobileNumberPortableRegion', php($region), $this->phoneUtil->isMobileNumberPortableRegion($region))
            ->add('getSupportedTypesForRegion', php($region), $types);
    }

    /**
     * @param list<PhoneNumberType> $types
     */
    private function examples(string $region, array $types): Section
    {
        $section = (new Section('examples', 'Example numbers', 'PhoneNumberUtil', '$phoneUtil'))
            ->add('getExampleNumber', php($region), ...$this->example($this->phoneUtil->getExampleNumber($region)));

        foreach (self::DIALLED_IN_FULL as $type) {
            if (in_array($type, $types, true)) {
                $section->add(
                    'getExampleNumberForType',
                    php($region) . ', PhoneNumberType::' . $type->name,
                    ...$this->example($this->phoneUtil->getExampleNumberForType($region, $type)),
                );
            }
        }

        return $section->add('getInvalidExampleNumber', php($region), ...$this->example($this->phoneUtil->getInvalidExampleNumber($region)));
    }

    /**
     * An example as a link that looks it up, and beside it how it is written within the region.
     *
     * @return array{NumberLink|null, string}
     */
    private function example(?PhoneNumber $number): array
    {
        return [
            NumberLink::to($number, $this->phoneUtil),
            $number === null ? '' : $this->phoneUtil->format($number, PhoneNumberFormat::NATIONAL),
        ];
    }

    private function shortNumbers(string $region): Section
    {
        $section = new Section(
            'short-numbers',
            'Short numbers',
            'ShortNumberInfo',
            '$shortNumberInfo',
            '$shortNumberInfo = ShortNumberInfo::getInstance();',
        );

        $section->add('getExampleShortNumber', php($region), $this->shortNumber($this->shortNumberInfo->getExampleShortNumber($region), $region));

        foreach ([ShortNumberCost::TOLL_FREE, ShortNumberCost::STANDARD_RATE, ShortNumberCost::PREMIUM_RATE] as $cost) {
            $section->add(
                'getExampleShortNumberForCost',
                php($region) . ', ShortNumberCost::' . $cost->name,
                $this->shortNumber($this->shortNumberInfo->getExampleShortNumberForCost($region, $cost), $region),
            );
        }

        foreach (self::EMERGENCY_NUMBERS as $number) {
            $section->add('isEmergencyNumber', php($number) . ', ' . php($region), $this->shortNumberInfo->isEmergencyNumber($number, $region));
        }

        return $section;
    }

    /**
     * A short number as a link that looks it up in its region, or the empty string the library
     * gives when it has none.
     */
    private function shortNumber(string $number, string $region): NumberLink|string
    {
        return $number === '' ? '' : new NumberLink($number, $number, $region);
    }
}
