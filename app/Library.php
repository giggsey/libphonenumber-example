<?php

declare(strict_types=1);

namespace App;

use Composer\InstalledVersions;
use OutOfBoundsException;

/**
 * Facts about the installed copy of libphonenumber-for-php, and links to its documentation.
 */
final class Library
{
    public const PACKAGE = 'giggsey/libphonenumber-for-php';

    public const REPOSITORY = 'https://github.com/giggsey/libphonenumber-for-php';

    /**
     * The library's documentation, published from the docs/ folder of its repository.
     */
    public const DOCUMENTATION = 'https://giggsey.github.io/libphonenumber-for-php/';

    /**
     * Methods with a section of their own in the documentation, by page. Only these are linked,
     * so that a link never points at a heading that is not there.
     */
    private const DOCUMENTED = [
        'PhoneNumberUtil' => [
            'parse', 'getRegionCodeForNumber', 'getNumberType', 'canBeInternationallyDialled',
            'isPossibleNumber', 'isPossibleNumberWithReason', 'isPossibleNumberForTypeWithReason',
            'isValidNumber', 'isValidNumberForRegion', 'format', 'formatOutOfCountryCallingNumber',
            'formatNumberForMobileDialing', 'formatNationalNumberWithCarrierCode',
            'formatNationalNumberWithPreferredCarrierCode', 'getExampleNumber', 'getExampleNumberForType',
            'getInvalidExampleNumber', 'getCountryCodeForRegion', 'getRegionCodesForCountryCode',
        ],
        'ShortNumberInfo' => [
            'getExampleShortNumber', 'getExampleShortNumberForCost', 'isEmergencyNumber',
            'connectsToEmergencyNumber', 'isPossibleShortNumber', 'isPossibleShortNumberForRegion',
            'isValidShortNumber', 'isValidShortNumberForRegion', 'isCarrierSpecific',
            'isCarrierSpecificForRegion', 'getExpectedCost', 'getExpectedCostForRegion',
        ],
        'PhoneNumberOfflineGeocoder' => ['getDescriptionForNumber', 'getDescriptionForValidNumber'],
        'PhoneNumberToCarrierMapper' => ['getNameForNumber', 'getNameForValidNumber', 'getSafeDisplayName'],
        'PhoneNumberToTimeZonesMapper' => ['getTimeZonesForNumber'],
        'PhoneNumberMatcher' => [],
        'AsYouTypeFormatter' => [],
    ];

    /**
     * The installed release, such as "9.0.46".
     */
    public static function version(): string
    {
        try {
            return InstalledVersions::getPrettyVersion(self::PACKAGE) ?? 'unknown';
        } catch (OutOfBoundsException) {
            return 'unknown';
        }
    }

    /**
     * Where to read about the installed release on GitHub.
     */
    public static function releaseUrl(): string
    {
        return self::REPOSITORY . '/tree/' . self::gitReference();
    }

    /**
     * A documentation page, such as "PhoneNumberUtil".
     */
    public static function docsUrl(string $page): ?string
    {
        if (!isset(self::DOCUMENTED[$page])) {
            return null;
        }

        return self::DOCUMENTATION . 'docs/' . $page . '.html';
    }

    /**
     * The section of a documentation page that describes one method, if it has one.
     */
    public static function methodDocsUrl(string $page, string $method): ?string
    {
        if (!in_array($method, self::DOCUMENTED[$page] ?? [], true)) {
            return null;
        }

        return self::docsUrl($page) . '#' . strtolower($method);
    }

    /**
     * Releases are tagged with their version number. Anything else, such as a branch installed
     * while developing, falls back to the default branch.
     */
    private static function gitReference(): string
    {
        $version = self::version();

        return preg_match('/^\d+(\.\d+)+\z/', $version) === 1 ? $version : 'master';
    }
}
