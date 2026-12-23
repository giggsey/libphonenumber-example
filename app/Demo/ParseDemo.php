<?php

declare(strict_types=1);

namespace App\Demo;

use App\Report\NumberLink;
use App\Report\Section;
use libphonenumber\geocoding\PhoneNumberOfflineGeocoder;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberToCarrierMapper;
use libphonenumber\PhoneNumberToTimeZonesMapper;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\ShortNumberInfo;
use libphonenumber\ValidationResult;

use function App\View\php;

/**
 * Parses a phone number and reports what each part of libphonenumber-for-php has to say about it.
 *
 * This is the example the repository is named after: every row on the results page is one of the
 * calls made in this class, in the order they appear here.
 */
final class ParseDemo
{
    /**
     * Regions that are always among the first shown in the "calling from" table.
     */
    private const FEATURED_REGIONS = ['US', 'GB', 'FR', 'DE', 'IN', 'JP', 'AU', 'BR'];

    public function __construct(
        private readonly PhoneNumberUtil $phoneUtil,
        private readonly ShortNumberInfo $shortNumberInfo,
        private readonly PhoneNumberOfflineGeocoder $geocoder,
        private readonly PhoneNumberToCarrierMapper $carrierMapper,
        private readonly PhoneNumberToTimeZonesMapper $timeZoneMapper,
        private readonly Regions $regions,
    ) {}

    public static function create(): self
    {
        $phoneUtil = PhoneNumberUtil::getInstance();

        return new self(
            $phoneUtil,
            ShortNumberInfo::getInstance(),
            PhoneNumberOfflineGeocoder::getInstance(),
            PhoneNumberToCarrierMapper::getInstance(),
            PhoneNumberToTimeZonesMapper::getInstance(),
            new Regions($phoneUtil),
        );
    }

    public function run(ParseInput $input): ParseResult
    {
        $code = "\$phoneUtil = PhoneNumberUtil::getInstance();\n"
            . '$number = $phoneUtil->parseAndKeepRawInput('
            . php($input->number) . ', ' . php($input->defaultRegion) . ');';

        $upstreamUrl = 'https://libphonenumber.appspot.com/phonenumberparser?' . http_build_query([
            'number' => $input->number,
            'country' => $input->defaultRegion ?? '',
        ]);

        try {
            // Keeping the raw input lets getCountryCodeSource() and formatInOriginalFormat() work
            $number = $this->phoneUtil->parseAndKeepRawInput($input->number, $input->defaultRegion);
        } catch (NumberParseException $exception) {
            return new ParseResult($input, $code, $upstreamUrl, $exception, $this->explain($exception, $input));
        }

        // Null when the number is not valid anywhere, "001" for numbers that belong to no country
        $region = $this->phoneUtil->getRegionCodeForNumber($number);
        $country = $region === PhoneNumberUtil::REGION_CODE_FOR_NON_GEO_ENTITY ? null : $region;

        // Several methods ask where the number is being dialled from. Use the region picked in
        // the form, and failing that the number's own.
        $from = $input->defaultRegion ?? $country;

        $sections = [
            $this->parsedNumber($number),
            $this->validation($number, $input->defaultRegion),
            $this->information($number, $region, $input->language),
            $this->formatting($number, $from),
            $this->shortNumbers($number, $input->number, $from),
            $this->geocoding($number, $input->language, $input->userRegion),
            $this->carrier($number, $input->language),
            $this->timeZones($number),
            $this->examples($number, $country ?? $input->defaultRegion),
        ];

        $isValid = $this->phoneUtil->isValidNumber($number);

        return new ParseResult(
            $input,
            $code,
            $upstreamUrl,
            summary: $this->summary($number, $input, $region, $from),
            sections: array_values(array_filter($sections, static fn(Section $section): bool => $section->rows() !== [])),
            dialling: $isValid ? $this->dialling($number, $input->language) : [],
            featuredRegions: $this->featuredRegions($country, $input),
        );
    }

    /**
     * Why parse() refused the input, in words that say what to do about it.
     */
    private function explain(NumberParseException $exception, ParseInput $input): string
    {
        return match ($exception->getErrorType()) {
            NumberParseException::INVALID_COUNTRY_CODE => match (true) {
                // With a plus sign the number names its own country, so the default region is not looked at
                str_contains($input->number, '+') || str_contains($input->number, '＋') => 'It starts with a country calling code that does not exist.',
                $input->defaultRegion === null => 'It has no country code, so the library needs to be told which region it is from. '
                    . 'Pick a default region, or write the number in full, starting with a +.',
                !$this->regions->isSupported($input->defaultRegion) => $input->defaultRegion . ' is not a region the library knows, and the number has no country code to go by instead.',
                default => 'It starts with a country calling code that does not exist.',
            },
            NumberParseException::NOT_A_NUMBER => 'The library found nothing in it that could be a phone number.',
            NumberParseException::TOO_SHORT_AFTER_IDD,
            NumberParseException::TOO_SHORT_NSN => 'It has too few digits to be a phone number.',
            NumberParseException::TOO_LONG => 'It has too many digits to be a phone number.',
            default => $exception->getMessage(),
        };
    }

    /**
     * What parse() returned: a PhoneNumber object.
     */
    private function parsedNumber(PhoneNumber $number): Section
    {
        return (new Section('parsed-number', 'Parsed number', 'PhoneNumber', '$number'))
            ->add('getCountryCode', '', $number->getCountryCode())
            ->add('getNationalNumber', '', $number->getNationalNumber())
            ->add('getExtension', '', $number->getExtension())
            ->add('getCountryCodeSource', '', $number->getCountryCodeSource())
            ->add('isItalianLeadingZero', '', $number->isItalianLeadingZero())
            ->add('getNumberOfLeadingZeros', '', $number->getNumberOfLeadingZeros())
            ->add('getRawInput', '', $number->getRawInput())
            ->add('getPreferredDomesticCarrierCode', '', $number->getPreferredDomesticCarrierCode());
    }

    private function validation(PhoneNumber $number, ?string $defaultRegion): Section
    {
        $section = (new Section('validation', 'Validation', 'PhoneNumberUtil', '$phoneUtil'))
            // Quick: only looks at the length of the number
            ->add('isPossibleNumber', '$number', $this->phoneUtil->isPossibleNumber($number))
            ->add('isPossibleNumberWithReason', '$number', $this->phoneUtil->isPossibleNumberWithReason($number))
            // Thorough: checks the number against the patterns of the region's numbering plan
            ->add('isValidNumber', '$number', $this->phoneUtil->isValidNumber($number));

        if ($defaultRegion !== null) {
            $section->add(
                'isValidNumberForRegion',
                '$number, ' . php($defaultRegion),
                $this->phoneUtil->isValidNumberForRegion($number, $defaultRegion),
            );
        }

        return $section;
    }

    private function information(PhoneNumber $number, ?string $region, string $language): Section
    {
        $countryCode = (int) $number->getCountryCode();

        return (new Section('information', 'Number information', 'PhoneNumberUtil', '$phoneUtil'))
            ->add(
                'getRegionCodeForNumber',
                '$number',
                $region,
                $region === null ? '' : $this->regionName($region, $language),
            )
            ->add('getNumberType', '$number', $this->phoneUtil->getNumberType($number))
            ->add('isNumberGeographical', '$number', $this->phoneUtil->isNumberGeographical($number))
            ->add('canBeInternationallyDialled', '$number', $this->phoneUtil->canBeInternationallyDialled($number))
            ->add('getNationalSignificantNumber', '$number', $this->phoneUtil->getNationalSignificantNumber($number))
            ->add('getLengthOfGeographicalAreaCode', '$number', $this->phoneUtil->getLengthOfGeographicalAreaCode($number))
            ->add('getLengthOfNationalDestinationCode', '$number', $this->phoneUtil->getLengthOfNationalDestinationCode($number))
            ->add(
                'getRegionCodesForCountryCode',
                php($countryCode),
                $this->phoneUtil->getRegionCodesForCountryCode($countryCode),
            );
    }

    private function formatting(PhoneNumber $number, ?string $from): Section
    {
        $section = new Section('formatting', 'Formatting', 'PhoneNumberUtil', '$phoneUtil');

        foreach (PhoneNumberFormat::cases() as $format) {
            $section->add(
                'format',
                '$number, PhoneNumberFormat::' . $format->name,
                $this->phoneUtil->format($number, $format),
            );
        }

        if ($from !== null) {
            // Keeps the style the number was typed in, when that style was a recognised one
            $section->add(
                'formatInOriginalFormat',
                '$number, ' . php($from),
                $this->phoneUtil->formatInOriginalFormat($number, $from),
            );
        }

        return $section;
    }

    /**
     * How the number would be dialled from every region the library knows.
     *
     * @return list<DiallingRow>
     */
    private function dialling(PhoneNumber $number, string $language): array
    {
        $rows = [];
        foreach ($this->regions->all($language) as $regionCode => $regionName) {
            $rows[] = new DiallingRow(
                $regionCode,
                $regionName,
                $this->phoneUtil->formatOutOfCountryCallingNumber($number, $regionCode),
                $this->phoneUtil->formatNumberForMobileDialing($number, $regionCode, true),
            );
        }

        return $rows;
    }

    /**
     * Short numbers are things like 999, 112 and 5-digit SMS codes. They only mean something in
     * the region they are dialled from, so the more useful methods need to be told that region.
     *
     * @param string $rawInput The number as typed: the emergency number checks work on strings
     */
    private function shortNumbers(PhoneNumber $number, string $rawInput, ?string $from): Section
    {
        $section = new Section(
            'short-numbers',
            'Short numbers',
            'ShortNumberInfo',
            '$shortNumberInfo',
            '$shortNumberInfo = ShortNumberInfo::getInstance();',
        );

        $section
            ->add('isPossibleShortNumber', '$number', $this->shortNumberInfo->isPossibleShortNumber($number))
            ->add('isValidShortNumber', '$number', $this->shortNumberInfo->isValidShortNumber($number))
            ->add('getExpectedCost', '$number', $this->shortNumberInfo->getExpectedCost($number))
            ->add('isCarrierSpecific', '$number', $this->shortNumberInfo->isCarrierSpecific($number));

        if ($from === null) {
            return $section;
        }

        $numberAndRegion = '$number, ' . php($from);
        $inputAndRegion = php($rawInput) . ', ' . php($from);

        return $section
            ->add(
                'isPossibleShortNumberForRegion',
                $numberAndRegion,
                $this->shortNumberInfo->isPossibleShortNumberForRegion($number, $from),
            )
            ->add(
                'isValidShortNumberForRegion',
                $numberAndRegion,
                $this->shortNumberInfo->isValidShortNumberForRegion($number, $from),
            )
            ->add(
                'getExpectedCostForRegion',
                $numberAndRegion,
                $this->shortNumberInfo->getExpectedCostForRegion($number, $from),
            )
            ->add(
                'isCarrierSpecificForRegion',
                $numberAndRegion,
                $this->shortNumberInfo->isCarrierSpecificForRegion($number, $from),
            )
            ->add('isEmergencyNumber', $inputAndRegion, $this->shortNumberInfo->isEmergencyNumber($rawInput, $from))
            ->add(
                'connectsToEmergencyNumber',
                $inputAndRegion,
                $this->shortNumberInfo->connectsToEmergencyNumber($rawInput, $from),
            );
    }

    /**
     * @param string|null $userRegion When the number is from this region the geocoder leaves the
     *                                country out and names the city or area instead
     */
    private function geocoding(PhoneNumber $number, string $language, ?string $userRegion): Section
    {
        $section = new Section(
            'geocoding',
            'Geocoding',
            'PhoneNumberOfflineGeocoder',
            '$geocoder',
            '$geocoder = PhoneNumberOfflineGeocoder::getInstance();',
        );

        return $section->add(
            'getDescriptionForNumber',
            '$number, ' . php($language) . ($userRegion === null ? '' : ', ' . php($userRegion)),
            $this->geocoder->getDescriptionForNumber($number, $language, $userRegion),
        );
    }

    private function carrier(PhoneNumber $number, string $language): Section
    {
        $section = new Section(
            'carrier',
            'Carrier',
            'PhoneNumberToCarrierMapper',
            '$carrierMapper',
            '$carrierMapper = PhoneNumberToCarrierMapper::getInstance();',
        );

        $arguments = '$number, ' . php($language);

        return $section
            // The carrier the number was first issued to: it may since have been ported elsewhere
            ->add('getNameForNumber', $arguments, $this->carrierMapper->getNameForNumber($number, $language))
            // The same, but empty for regions where numbers can be ported between carriers
            ->add('getSafeDisplayName', $arguments, $this->carrierMapper->getSafeDisplayName($number, $language));
    }

    private function timeZones(PhoneNumber $number): Section
    {
        $section = new Section(
            'time-zones',
            'Time zones',
            'PhoneNumberToTimeZonesMapper',
            '$timeZoneMapper',
            '$timeZoneMapper = PhoneNumberToTimeZonesMapper::getInstance();',
        );

        return $section->add('getTimeZonesForNumber', '$number', $this->timeZoneMapper->getTimeZonesForNumber($number));
    }

    /**
     * Numbers that are valid for a region, handy as test data.
     */
    private function examples(PhoneNumber $number, ?string $region): Section
    {
        $section = new Section('examples', 'Example numbers', 'PhoneNumberUtil', '$phoneUtil');

        if ($region === null) {
            $countryCode = (int) $number->getCountryCode();
            if (in_array($countryCode, $this->phoneUtil->getSupportedGlobalNetworkCallingCodes(), true)) {
                $section->add(
                    'getExampleNumberForNonGeoEntity',
                    php($countryCode),
                    NumberLink::to($this->phoneUtil->getExampleNumberForNonGeoEntity($countryCode), $this->phoneUtil),
                );
            }

            return $section;
        }

        if (!$this->regions->isSupported($region)) {
            return $section;
        }

        $types = [PhoneNumberType::MOBILE];
        $type = $this->phoneUtil->getNumberType($number);
        if (!in_array($type, [PhoneNumberType::FIXED_LINE, PhoneNumberType::FIXED_LINE_OR_MOBILE, PhoneNumberType::MOBILE, PhoneNumberType::UNKNOWN], true)) {
            $types[] = $type;
        }

        $section->add(
            'getExampleNumber',
            php($region),
            NumberLink::to($this->phoneUtil->getExampleNumber($region), $this->phoneUtil),
        );

        foreach ($types as $exampleType) {
            $section->add(
                'getExampleNumberForType',
                php($region) . ', PhoneNumberType::' . $exampleType->name,
                NumberLink::to($this->phoneUtil->getExampleNumberForType($region, $exampleType), $this->phoneUtil),
            );
        }

        $section->add(
            'getInvalidExampleNumber',
            php($region),
            NumberLink::to($this->phoneUtil->getInvalidExampleNumber($region), $this->phoneUtil),
        );

        $shortNumber = $this->shortNumberInfo->getExampleShortNumber($region);

        return $section->addCallOn(
            '$shortNumberInfo',
            'ShortNumberInfo',
            'getExampleShortNumber',
            php($region),
            $shortNumber === '' ? '' : new NumberLink($shortNumber, $shortNumber, $region),
        );
    }

    private function summary(PhoneNumber $number, ParseInput $input, ?string $region, ?string $from): Summary
    {
        $countryCode = (int) $number->getCountryCode();
        $type = $this->phoneUtil->getNumberType($number);
        $isShortNumber = $from === null
            ? $this->shortNumberInfo->isValidShortNumber($number)
            : $this->shortNumberInfo->isValidShortNumberForRegion($number, $from);

        if ($this->phoneUtil->isValidNumber($number)) {
            $verdict = Verdict::Valid;
            $explanation = '';
        } elseif ($isShortNumber) {
            $verdict = Verdict::ValidShortNumber;
            $explanation = $from !== null && $this->shortNumberInfo->isEmergencyNumber($input->number, $from)
                ? 'An emergency number in ' . $this->regionName($from, $input->language) . '.'
                : 'Too short to be a full phone number, but recognised as a short code.';
        } elseif ($this->phoneUtil->isPossibleNumber($number)) {
            $verdict = Verdict::PossibleOnly;
            $explanation = $this->phoneUtil->isPossibleNumberWithReason($number) === ValidationResult::IS_POSSIBLE_LOCAL_ONLY
                ? 'This looks like a local number that is missing its area code.'
                : 'It is the right length, but the digits are not in any range that is in use.';
        } else {
            $verdict = Verdict::NotPossible;
            $explanation = match ($this->phoneUtil->isPossibleNumberWithReason($number)) {
                ValidationResult::TOO_SHORT => 'It has too few digits for a number starting +' . $countryCode . '.',
                ValidationResult::TOO_LONG => 'It has too many digits for a number starting +' . $countryCode . '.',
                ValidationResult::INVALID_COUNTRY_CODE => '+' . $countryCode . ' is not a country calling code.',
                ValidationResult::INVALID_LENGTH => 'No number starting +' . $countryCode . ' has this many digits.',
                default => '',
            };
        }

        // A number that is not valid has no region of its own, so fall back to the main region
        // for its calling code to at least say which country it was aimed at.
        $placedIn = $region ?? $this->phoneUtil->getRegionCodeForCountryCode($countryCode);
        $regionName = $placedIn === PhoneNumberUtil::UNKNOWN_REGION ? '' : $this->regionName($placedIn, $input->language);

        $location = $this->geocoder->getDescriptionForNumber($number, $input->language, $input->userRegion);

        $timeZones = array_values(array_filter(
            $this->timeZoneMapper->getTimeZonesForNumber($number),
            static fn(string $timeZone): bool => $timeZone !== PhoneNumberToTimeZonesMapper::getUnknownTimeZone(),
        ));

        return new Summary(
            $this->phoneUtil->format(
                $number,
                $verdict === Verdict::ValidShortNumber ? PhoneNumberFormat::NATIONAL : PhoneNumberFormat::INTERNATIONAL,
            ),
            $this->phoneUtil->format($number, PhoneNumberFormat::E164),
            $verdict,
            $explanation,
            $type === PhoneNumberType::UNKNOWN ? '' : self::typeName($type),
            $countryCode,
            $region,
            $regionName,
            // Numbers without a geographical area are described by country, which is already shown
            $location === $regionName ? '' : $location,
            $this->carrierMapper->getNameForNumber($number, $input->language),
            $timeZones,
        );
    }

    /**
     * @return list<string>
     */
    private function featuredRegions(?string $country, ParseInput $input): array
    {
        $candidates = array_filter(
            [$country, $input->defaultRegion, $input->userRegion, ...self::FEATURED_REGIONS],
            fn(?string $regionCode): bool => $regionCode !== null && $this->regions->isSupported($regionCode),
        );

        return array_slice(array_values(array_unique($candidates)), 0, count(self::FEATURED_REGIONS));
    }

    private function regionName(string $regionCode, string $language): string
    {
        return $regionCode === PhoneNumberUtil::REGION_CODE_FOR_NON_GEO_ENTITY
            ? 'Non-geographic'
            : $this->regions->name($regionCode, $language);
    }

    /**
     * "FIXED_LINE_OR_MOBILE" becomes "Fixed line or mobile". Written to cope with types that are
     * added to the library after this was.
     */
    private static function typeName(PhoneNumberType $type): string
    {
        return match ($type) {
            PhoneNumberType::TOLL_FREE => 'Toll-free',
            PhoneNumberType::VOIP => 'VoIP',
            PhoneNumberType::UAN => 'Universal access number',
            default => ucfirst(strtolower(str_replace('_', ' ', $type->name))),
        };
    }
}
