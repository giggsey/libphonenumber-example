<?php

declare(strict_types=1);

namespace Tests\Unit\Demo;

use App\Demo\Regions;
use libphonenumber\PhoneNumberUtil;
use PHPUnit\Framework\TestCase;

final class RegionsTest extends TestCase
{
    private Regions $regions;

    protected function setUp(): void
    {
        $this->regions = new Regions(PhoneNumberUtil::getInstance());
    }

    public function testEveryRegionTheLibrarySupportsIsListedWithItsCallingCode(): void
    {
        $phoneUtil = PhoneNumberUtil::getInstance();
        $callingCodes = $this->regions->callingCodes();

        $expected = $phoneUtil->getSupportedRegions();
        $listed = array_keys($callingCodes);
        sort($expected);
        sort($listed);

        self::assertSame($expected, $listed);

        foreach (['GB' => 44, 'US' => 1, 'CA' => 1, 'JE' => 44, 'FR' => 33, 'KZ' => 7] as $region => $callingCode) {
            self::assertSame($callingCode, $callingCodes[$region]);
            self::assertSame($callingCode, $phoneUtil->getCountryCodeForRegion($region));
        }
    }

    public function testOnlyRealTwoLetterRegionsAreSupported(): void
    {
        self::assertTrue($this->regions->isSupported('GB'));
        self::assertFalse($this->regions->isSupported('gb'));
        self::assertFalse($this->regions->isSupported('XX'));
        self::assertFalse($this->regions->isSupported('001'));
        self::assertFalse($this->regions->isSupported(''));
    }

    public function testRegionsAreNamedInTheLanguageAskedFor(): void
    {
        self::assertSame('United Kingdom', $this->regions->name('GB'));
        self::assertSame('Vereinigtes Königreich', $this->regions->name('GB', 'de'));
        self::assertSame('Royaume-Uni', $this->regions->name('GB', 'fr'));
        self::assertSame('Royaume-Uni', $this->regions->name('GB', 'fr_CA'));
        self::assertSame('Royaume-Uni', $this->regions->name('GB', 'FR-ca'));
    }

    public function testUnknownLanguagesAndRegionsFallBack(): void
    {
        self::assertSame('United Kingdom', $this->regions->name('GB', 'xx'));
        self::assertSame('United Kingdom', $this->regions->name('GB', 'tlh-Latn-US'));
        self::assertSame('XX', $this->regions->name('XX'));
    }

    public function testALanguageNameIsNeverUsedToReachOutsideTheLocaleData(): void
    {
        foreach (['../../../../etc/passwd', '..', 'en/../de', "en\0", '/tmp'] as $language) {
            self::assertSame('United Kingdom', $this->regions->name('GB', $language));
        }
    }

    public function testEveryRegionHasANameAndTheListIsSortedByIt(): void
    {
        $all = $this->regions->all();

        self::assertCount(count($this->regions->callingCodes()), $all);

        foreach ($all as $name) {
            self::assertNotSame('', $name);
        }

        $codes = array_keys($all);
        $position = static fn(string $code): int => (int) array_search($code, $codes, true);

        // Accented names sort with their plain neighbours rather than after "Z":
        // Åland Islands before Albania, and Côte d’Ivoire before Croatia
        self::assertLessThan($position('AL'), $position('AX'));
        self::assertLessThan($position('HR'), $position('CI'));
        self::assertSame('AF', $codes[0]);
        self::assertSame('ZW', $codes[count($codes) - 1]);
    }
}
