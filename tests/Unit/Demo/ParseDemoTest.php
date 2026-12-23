<?php

declare(strict_types=1);

namespace Tests\Unit\Demo;

use App\Demo\ParseDemo;
use App\Demo\ParseInput;
use App\Demo\ParseResult;
use App\Demo\Verdict;
use App\Report\NumberLink;
use App\Report\Section;
use libphonenumber\CountryCodeSource;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\ShortNumberCost;
use libphonenumber\ValidationResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The numbers used here are from ranges set aside for examples and drama, which is the nearest
 * thing a phone number has to staying the same from one metadata release to the next.
 */
final class ParseDemoTest extends TestCase
{
    private static function demo(string $number, ?string $region = null, string $language = 'en', ?string $userRegion = null): ParseResult
    {
        return ParseDemo::create()->run(new ParseInput($number, $region, $language, $userRegion));
    }

    private static function section(ParseResult $result, string $id): Section
    {
        foreach ($result->sections as $section) {
            if ($section->id === $id) {
                return $section;
            }
        }

        self::fail('The result has no "' . $id . '" section');
    }

    /**
     * What one call returned, found by its method name and, where a method is called more than
     * once, part of its arguments.
     */
    private static function returned(ParseResult $result, string $sectionId, string $method, string $argumentsContain = ''): mixed
    {
        foreach (self::section($result, $sectionId)->rows() as $row) {
            if ($row->method === $method && str_contains($row->arguments, $argumentsContain)) {
                return $row->value;
            }
        }

        self::fail('No call to ' . $method . '() in the "' . $sectionId . '" section');
    }

    public function testAValidNumberGetsAFullReport(): void
    {
        $result = self::demo('0117 496 0123', 'GB');

        self::assertNull($result->error);
        self::assertNotNull($result->summary);
        self::assertSame(Verdict::Valid, $result->summary->verdict);
        self::assertSame('+44 117 496 0123', $result->summary->headline);
        self::assertSame('+441174960123', $result->summary->e164);
        self::assertSame('Fixed line', $result->summary->type);
        self::assertSame(44, $result->summary->countryCode);
        self::assertSame('GB', $result->summary->regionCode);
        self::assertSame('United Kingdom', $result->summary->regionName);
        self::assertSame('Bristol', $result->summary->location);
        self::assertSame(['Europe/London'], $result->summary->timeZones);

        self::assertSame(
            ['parsed-number', 'validation', 'information', 'formatting', 'short-numbers', 'geocoding', 'carrier', 'time-zones', 'examples'],
            array_map(static fn(Section $section): string => $section->id, $result->sections),
        );

        self::assertSame(44, self::returned($result, 'parsed-number', 'getCountryCode'));
        self::assertSame('1174960123', self::returned($result, 'parsed-number', 'getNationalNumber'));
        self::assertSame(CountryCodeSource::FROM_DEFAULT_COUNTRY, self::returned($result, 'parsed-number', 'getCountryCodeSource'));
        self::assertSame('0117 496 0123', self::returned($result, 'parsed-number', 'getRawInput'));

        self::assertTrue(self::returned($result, 'validation', 'isPossibleNumber'));
        self::assertSame(ValidationResult::IS_POSSIBLE, self::returned($result, 'validation', 'isPossibleNumberWithReason'));
        self::assertTrue(self::returned($result, 'validation', 'isValidNumber'));
        self::assertTrue(self::returned($result, 'validation', 'isValidNumberForRegion'));

        self::assertSame('GB', self::returned($result, 'information', 'getRegionCodeForNumber'));
        self::assertSame(PhoneNumberType::FIXED_LINE, self::returned($result, 'information', 'getNumberType'));

        self::assertSame('+441174960123', self::returned($result, 'formatting', 'format', '::E164'));
        self::assertSame('+44 117 496 0123', self::returned($result, 'formatting', 'format', '::INTERNATIONAL'));
        self::assertSame('0117 496 0123', self::returned($result, 'formatting', 'format', '::NATIONAL'));
        self::assertSame('tel:+44-117-496-0123', self::returned($result, 'formatting', 'format', '::RFC3966'));
        self::assertSame('0117 496 0123', self::returned($result, 'formatting', 'formatInOriginalFormat'));

        self::assertFalse(self::returned($result, 'short-numbers', 'isValidShortNumber'));
        self::assertSame(ShortNumberCost::UNKNOWN_COST, self::returned($result, 'short-numbers', 'getExpectedCost'));
        self::assertFalse(self::returned($result, 'short-numbers', 'isEmergencyNumber'));

        self::assertSame('Bristol', self::returned($result, 'geocoding', 'getDescriptionForNumber'));
        self::assertSame(['Europe/London'], self::returned($result, 'time-zones', 'getTimeZonesForNumber'));

        self::assertInstanceOf(NumberLink::class, self::returned($result, 'examples', 'getExampleNumber'));
        self::assertInstanceOf(NumberLink::class, self::returned($result, 'examples', 'getExampleShortNumber'));
    }

    public function testTheCodeShownIsTheCodeThatRan(): void
    {
        self::assertSame(
            "\$phoneUtil = PhoneNumberUtil::getInstance();\n\$number = \$phoneUtil->parseAndKeepRawInput('0117 496 0123', 'GB');",
            self::demo('0117 496 0123', 'GB')->code,
        );

        self::assertStringEndsWith("parseAndKeepRawInput('+44 117 496 0123', null);", self::demo('+44 117 496 0123')->code);

        // Quotes and backslashes in the input have to come out as valid PHP
        self::assertStringEndsWith("parseAndKeepRawInput('it\\'s \\\\ here', null);", self::demo("it's \\ here")->code);
    }

    public function testAValidNumberCanBeDialledFromEveryRegion(): void
    {
        $result = self::demo('+44 117 496 0123');

        self::assertCount(count(PhoneNumberUtil::getInstance()->getSupportedRegions()), $result->dialling);

        $byRegion = [];
        foreach ($result->dialling as $row) {
            $byRegion[$row->regionCode] = $row;
        }

        self::assertSame('0117 496 0123', $byRegion['GB']->outOfCountry);
        self::assertSame('011 44 117 496 0123', $byRegion['US']->outOfCountry);
        self::assertSame('00 44 117 496 0123', $byRegion['FR']->outOfCountry);
        self::assertSame('+44 117 496 0123', $byRegion['FR']->mobileDialling);
        self::assertSame('France', $byRegion['FR']->regionName);

        // The number's own country leads the short list
        self::assertSame('GB', $result->featuredRegions[0]);
        self::assertSame('GB', $result->featuredDialling()[0]->regionCode);
        self::assertCount(8, $result->featuredDialling());
        self::assertCount(8, array_unique($result->featuredRegions));
    }

    public function testRegionNamesFollowTheLanguageAskedFor(): void
    {
        $result = self::demo('+49 30 123456', null, 'fr', 'FR');

        self::assertNotNull($result->summary);
        self::assertSame('Allemagne', $result->summary->regionName);

        // To a reader in France the geocoder only names the country, which is not worth saying twice
        self::assertSame('Allemagne', self::returned($result, 'geocoding', 'getDescriptionForNumber'));
        self::assertSame('', $result->summary->location);

        foreach ($result->dialling as $row) {
            if ($row->regionCode === 'GB') {
                self::assertSame('Royaume-Uni', $row->regionName);
            }
        }

        // To a reader in Germany it names the city
        $local = self::demo('+49 30 123456', null, 'de', 'DE');

        self::assertNotNull($local->summary);
        self::assertSame('Deutschland', $local->summary->regionName);
        self::assertSame('Berlin', $local->summary->location);
    }

    public function testALanguageWithoutNamesFallsBackToEnglish(): void
    {
        $result = self::demo('+44 117 496 0123', null, 'xx');

        self::assertNotNull($result->summary);
        self::assertSame('United Kingdom', $result->summary->regionName);
    }

    public function testAnExtensionIsKept(): void
    {
        $result = self::demo('+1 650 253 0000 ext. 4321');

        self::assertSame('4321', self::returned($result, 'parsed-number', 'getExtension'));
        self::assertSame(CountryCodeSource::FROM_NUMBER_WITH_PLUS_SIGN, self::returned($result, 'parsed-number', 'getCountryCodeSource'));
        self::assertSame('tel:+1-650-253-0000;ext=4321', self::returned($result, 'formatting', 'format', '::RFC3966'));
    }

    public function testAnEmergencyNumberIsAValidShortNumber(): void
    {
        $result = self::demo('112', 'FR');

        self::assertNotNull($result->summary);
        self::assertSame(Verdict::ValidShortNumber, $result->summary->verdict);
        self::assertSame('112', $result->summary->headline);
        self::assertSame('An emergency number in France.', $result->summary->explanation);
        self::assertSame([], $result->dialling);

        self::assertFalse(self::returned($result, 'validation', 'isValidNumber'));
        self::assertTrue(self::returned($result, 'short-numbers', 'isValidShortNumberForRegion'));
        self::assertTrue(self::returned($result, 'short-numbers', 'isEmergencyNumber'));
        self::assertTrue(self::returned($result, 'short-numbers', 'connectsToEmergencyNumber'));
        self::assertSame(ShortNumberCost::TOLL_FREE, self::returned($result, 'short-numbers', 'getExpectedCostForRegion'));
    }

    public function testANumberTiedToNoCountryIsStillReported(): void
    {
        $result = self::demo('+800 1234 5678');

        self::assertNotNull($result->summary);
        self::assertSame(Verdict::Valid, $result->summary->verdict);
        self::assertSame('001', $result->summary->regionCode);
        self::assertSame('Toll-free', $result->summary->type);
        self::assertSame('001', self::returned($result, 'information', 'getRegionCodeForNumber'));
        self::assertInstanceOf(NumberLink::class, self::returned($result, 'examples', 'getExampleNumberForNonGeoEntity'));

        // No region to ask about, so the questions that need one are left out rather than guessed at
        self::assertNull(self::findRow($result, 'short-numbers', 'isEmergencyNumber'));
        self::assertNull(self::findRow($result, 'formatting', 'formatInOriginalFormat'));
    }

    private static function findRow(ParseResult $result, string $sectionId, string $method): ?string
    {
        foreach (self::section($result, $sectionId)->rows() as $row) {
            if ($row->method === $method) {
                return $row->method;
            }
        }

        return null;
    }

    /**
     * @return iterable<string, array{string, string|null, Verdict, string}>
     */
    public static function numbersThatAreNotValid(): iterable
    {
        yield 'the right length, in no range that is used' => ['+1 555 555 5555', null, Verdict::PossibleOnly, 'not in any range'];
        yield 'a local number without its area code' => ['253-0000', 'US', Verdict::PossibleOnly, 'missing its area code'];
        yield 'too many digits' => ['+44 117 496 01234', null, Verdict::NotPossible, 'too many digits'];
        yield 'too few digits' => ['+1 650 253 000', null, Verdict::NotPossible, 'too few digits'];
    }

    #[DataProvider('numbersThatAreNotValid')]
    public function testANumberThatIsNotValidIsExplained(string $number, ?string $region, Verdict $verdict, string $explanation): void
    {
        $result = self::demo($number, $region);

        self::assertNotNull($result->summary);
        self::assertSame($verdict, $result->summary->verdict);
        self::assertStringContainsString($explanation, $result->summary->explanation);
        self::assertFalse(self::returned($result, 'validation', 'isValidNumber'));
        self::assertSame([], $result->dialling);
    }

    /**
     * @return iterable<string, array{string, string|null, int, string, string}>
     */
    public static function inputThatCannotBeParsed(): iterable
    {
        yield 'a national number with no region' => ['0161 496 0000', null, NumberParseException::INVALID_COUNTRY_CODE, 'INVALID_COUNTRY_CODE', 'Pick a default region'];
        yield 'a region the library does not know' => ['0161 496 0000', 'XX', NumberParseException::INVALID_COUNTRY_CODE, 'INVALID_COUNTRY_CODE', 'XX is not a region'];
        yield 'a calling code that does not exist' => ['+999 123456', null, NumberParseException::INVALID_COUNTRY_CODE, 'INVALID_COUNTRY_CODE', 'does not exist'];
        yield 'not a number at all' => ['hello', 'GB', NumberParseException::NOT_A_NUMBER, 'NOT_A_NUMBER', 'nothing in it'];
        yield 'far too long' => ['+44 1234567890123456789', null, NumberParseException::TOO_LONG, 'TOO_LONG', 'too many digits'];
        yield 'far too short' => ['+44 1', null, NumberParseException::TOO_SHORT_NSN, 'TOO_SHORT_NSN', 'too few digits'];
    }

    #[DataProvider('inputThatCannotBeParsed')]
    public function testInputThatCannotBeParsedGivesTheReason(string $number, ?string $region, int $type, string $typeName, string $explanation): void
    {
        $result = self::demo($number, $region);

        self::assertNull($result->summary);
        self::assertSame([], $result->sections);
        self::assertSame([], $result->dialling);
        self::assertInstanceOf(NumberParseException::class, $result->error);
        self::assertSame($type, $result->error->getErrorType());
        self::assertSame($typeName, $result->errorType());
        self::assertStringContainsString($explanation, $result->errorExplanation);
    }

    public function testEveryResultLinksToTheSameLookupInGooglesDemo(): void
    {
        self::assertSame(
            'https://libphonenumber.appspot.com/phonenumberparser?number=0117+496+0123&country=GB',
            self::demo('0117 496 0123', 'GB')->upstreamUrl,
        );
        self::assertSame(
            'https://libphonenumber.appspot.com/phonenumberparser?number=%2B999+1%262&country=',
            self::demo('+999 1&2')->upstreamUrl,
        );
    }

    public function testEveryTypeOfNumberHasAReadableName(): void
    {
        $name = new \ReflectionMethod(ParseDemo::class, 'typeName');

        foreach (PhoneNumberType::cases() as $type) {
            $readable = $name->invoke(null, $type);

            self::assertIsString($readable);
            self::assertMatchesRegularExpression('/^[A-Z][A-Za-z -]+$/', $readable, $type->name);
        }
    }
}
