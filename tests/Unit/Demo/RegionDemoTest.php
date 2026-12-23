<?php

declare(strict_types=1);

namespace Tests\Unit\Demo;

use App\Demo\RegionDemo;
use App\Demo\Regions;
use App\Report\NumberLink;
use App\Report\Row;
use App\Report\Section;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use PHPUnit\Framework\TestCase;

final class RegionDemoTest extends TestCase
{
    /**
     * @return array<string, Row> The calls of one section, by how they are written
     */
    private static function calls(Section $section): array
    {
        $calls = [];
        foreach ($section->rows() as $row) {
            $calls[$row->call()] = $row;
        }

        return $calls;
    }

    public function testARegionIsDescribedByItsCallingCodeAndWhoSharesIt(): void
    {
        $result = RegionDemo::create()->run('GB');

        self::assertSame('GB', $result->regionCode);
        self::assertSame('United Kingdom', $result->name);
        self::assertSame(44, $result->callingCode);
        self::assertSame(['GG' => 'Guernsey', 'IM' => 'Isle of Man', 'JE' => 'Jersey'], $result->sharedWith);
        self::assertSame('0', $result->nationalPrefix);
        self::assertInstanceOf(NumberLink::class, $result->example);
        self::assertStringStartsWith('+44 ', $result->example->text);
        self::assertSame(['region', 'examples', 'short-numbers'], array_map(static fn(Section $section): string => $section->id, $result->sections));

        $facts = self::calls($result->sections[0]);

        self::assertSame(44, $facts["\$phoneUtil->getCountryCodeForRegion('GB')"]->value);
        self::assertSame(['GB', 'GG', 'IM', 'JE'], $facts['$phoneUtil->getRegionCodesForCountryCode(44)']->value);
        self::assertSame('GB', $facts['$phoneUtil->getRegionCodeForCountryCode(44)']->value);
        self::assertSame('0', $facts["\$phoneUtil->getNddPrefixForRegion('GB', true)"]->value);
        self::assertFalse($facts["\$phoneUtil->isNANPACountry('GB')"]->value);
        self::assertContains(PhoneNumberType::MOBILE, (array) $facts["\$phoneUtil->getSupportedTypesForRegion('GB')"]->value);
    }

    public function testThereIsAnExampleOfEveryKindOfNumberTheRegionHas(): void
    {
        $examples = self::calls(RegionDemo::create()->run('GB')->sections[1]);

        $mobile = $examples["\$phoneUtil->getExampleNumberForType('GB', PhoneNumberType::MOBILE)"];
        self::assertInstanceOf(NumberLink::class, $mobile->value);
        self::assertStringStartsWith('+44 7', $mobile->value->text);
        self::assertSame(['phonenumber' => $mobile->value->number, 'country' => ''], $mobile->value->query());

        // Beside it, how the number is written at home
        self::assertStringStartsWith('07', $mobile->note);

        self::assertArrayHasKey("\$phoneUtil->getExampleNumber('GB')", $examples);
        self::assertArrayHasKey("\$phoneUtil->getInvalidExampleNumber('GB')", $examples);

        // Kinds the region does not have are not asked for, nor are those that are not dialled in full
        self::assertArrayNotHasKey("\$phoneUtil->getExampleNumberForType('GB', PhoneNumberType::VOICEMAIL)", $examples);
        self::assertArrayNotHasKey("\$phoneUtil->getExampleNumberForType('GB', PhoneNumberType::EMERGENCY)", $examples);
    }

    public function testShortNumbersAreLookedUpInTheirRegion(): void
    {
        $short = self::calls(RegionDemo::create()->run('GB')->sections[2]);

        $example = $short["\$shortNumberInfo->getExampleShortNumber('GB')"]->value;
        self::assertInstanceOf(NumberLink::class, $example);
        self::assertSame('GB', $example->region);

        self::assertTrue($short["\$shortNumberInfo->isEmergencyNumber('999', 'GB')"]->value);
        self::assertFalse($short["\$shortNumberInfo->isEmergencyNumber('911', 'GB')"]->value);
        self::assertTrue(self::calls(RegionDemo::create()->run('US')->sections[2])["\$shortNumberInfo->isEmergencyNumber('911', 'US')"]->value);
    }

    public function testEveryRegionTheLibraryKnowsCanBeShown(): void
    {
        $demo = RegionDemo::create();
        $regions = new Regions(PhoneNumberUtil::getInstance());

        foreach (array_keys($regions->all()) as $region) {
            $result = $demo->run($region);

            self::assertGreaterThan(0, $result->callingCode, $region);
            self::assertNotSame('', $result->name, $region);
            self::assertArrayNotHasKey($region, $result->sharedWith);

            // No example the page promises is missing
            foreach ($result->sections[1]->rows() as $row) {
                self::assertInstanceOf(NumberLink::class, $row->value, $row->call());
            }
        }
    }
}
