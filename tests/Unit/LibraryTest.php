<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Library;
use libphonenumber\geocoding\PhoneNumberOfflineGeocoder;
use libphonenumber\PhoneNumberToCarrierMapper;
use libphonenumber\PhoneNumberToTimeZonesMapper;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\ShortNumberInfo;
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;

final class LibraryTest extends TestCase
{
    public function testTheInstalledVersionIsKnown(): void
    {
        self::assertMatchesRegularExpression('/^\d+\.\d+\.\d+/', Library::version());
        self::assertSame(
            'https://github.com/giggsey/libphonenumber-for-php/tree/' . Library::version(),
            Library::releaseUrl(),
        );
    }

    public function testDocumentedClassesAndMethodsLinkToTheirPlaceInTheDocumentation(): void
    {
        self::assertSame(
            'https://giggsey.github.io/libphonenumber-for-php/docs/PhoneNumberUtil.html',
            Library::docsUrl('PhoneNumberUtil'),
        );
        self::assertSame(
            'https://giggsey.github.io/libphonenumber-for-php/docs/ShortNumberInfo.html#isemergencynumber',
            Library::methodDocsUrl('ShortNumberInfo', 'isEmergencyNumber'),
        );
    }

    public function testNothingIsLinkedThatTheDocumentationDoesNotCover(): void
    {
        self::assertNull(Library::docsUrl('PhoneNumber'));
        self::assertNull(Library::methodDocsUrl('PhoneNumber', 'getCountryCode'));
        self::assertNull(Library::methodDocsUrl('PhoneNumberUtil', 'isNumberGeographical'));
        self::assertNull(Library::methodDocsUrl('PhoneNumberUtil', 'PARSE'));
    }

    public function testEveryMethodSaidToBeDocumentedStillExistsInTheLibrary(): void
    {
        $classes = [
            'PhoneNumberUtil' => PhoneNumberUtil::class,
            'ShortNumberInfo' => ShortNumberInfo::class,
            'PhoneNumberOfflineGeocoder' => PhoneNumberOfflineGeocoder::class,
            'PhoneNumberToCarrierMapper' => PhoneNumberToCarrierMapper::class,
            'PhoneNumberToTimeZonesMapper' => PhoneNumberToTimeZonesMapper::class,
        ];

        $documented = (new ReflectionClassConstant(Library::class, 'DOCUMENTED'))->getValue();
        self::assertIsArray($documented);

        foreach ($classes as $page => $class) {
            self::assertArrayHasKey($page, $documented);
            self::assertIsArray($documented[$page]);

            foreach ($documented[$page] as $method) {
                self::assertIsString($method);
                self::assertTrue(method_exists($class, $method), $class . '::' . $method . '() is gone');
            }
        }
    }
}
