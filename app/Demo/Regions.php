<?php

declare(strict_types=1);

namespace App\Demo;

use Collator;
use Giggsey\Locale\Locale;
use libphonenumber\PhoneNumberUtil;
use RuntimeException;
use Throwable;

/**
 * Names and calling codes for the regions the library has metadata for.
 */
final class Regions
{
    /** @var array<string, array<array-key, string>> Region names by language */
    private array $names = [];

    /** @var array<string, int>|null */
    private ?array $callingCodes = null;

    public function __construct(private readonly PhoneNumberUtil $phoneUtil) {}

    /**
     * Whether this is a two-letter region the library knows about.
     */
    public function isSupported(string $regionCode): bool
    {
        return isset($this->callingCodes()[$regionCode]);
    }

    /**
     * The name of a region in a language, falling back to English and then to the code itself.
     */
    public function name(string $regionCode, string $language = 'en'): string
    {
        return $this->namesIn($language)[$regionCode] ?? $this->namesIn('en')[$regionCode] ?? $regionCode;
    }

    /**
     * Every supported region as code => name, sorted by name.
     *
     * @return array<string, string>
     */
    public function all(string $language = 'en'): array
    {
        $regions = [];
        foreach (array_keys($this->callingCodes()) as $regionCode) {
            $regions[$regionCode] = $this->name($regionCode, $language);
        }

        if (!self::sortAsTheLanguageDoes($regions, $language)) {
            uasort($regions, static fn(string $a, string $b): int => strcmp(self::sortKey($a), self::sortKey($b)));
        }

        return $regions;
    }

    /**
     * The country calling code of every supported region, e.g. 'GB' => 44.
     *
     * Read from the map the library keeps in memory, which avoids loading the metadata of all
     * 240-odd regions just to fill a dropdown.
     *
     * @return array<string, int>
     */
    public function callingCodes(): array
    {
        if ($this->callingCodes === null) {
            $this->callingCodes = [];
            foreach ($this->phoneUtil->getSupportedCallingCodes() as $callingCode) {
                foreach ($this->phoneUtil->getRegionCodesForCountryCode($callingCode) as $regionCode) {
                    if ($regionCode !== PhoneNumberUtil::REGION_CODE_FOR_NON_GEO_ENTITY) {
                        $this->callingCodes[$regionCode] = $callingCode;
                    }
                }
            }
        }

        return $this->callingCodes;
    }

    /**
     * @return array<array-key, string>
     */
    private function namesIn(string $language): array
    {
        $language = strtolower(str_replace('_', '-', $language));

        if (!isset($this->names[$language])) {
            $this->names[$language] = [];

            // "zh-hant-hk" is looked up as zh-hant-hk, then zh-hant, then zh
            for ($parts = explode('-', $language); $parts !== []; array_pop($parts)) {
                try {
                    $this->names[$language] = Locale::getAllCountriesForLocale(implode('-', $parts));
                    break;
                } catch (RuntimeException) {
                    // No names in this variant of the language: try a more general one
                }
            }
        }

        return $this->names[$language];
    }

    /**
     * Sorts names by the rules of their own language, which takes PHP's intl extension.
     *
     * @param array<string, string> $names
     *
     * @return bool False when it could not be done and the names are as they were
     */
    private static function sortAsTheLanguageDoes(array &$names, string $language): bool
    {
        if (!class_exists(Collator::class)) {
            return false;
        }

        try {
            return (new Collator($language))->asort($names);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * For when the intl extension is missing: makes "Åland Islands" sort under A and
     * "Côte d’Ivoire" before "Croatia", which covers the English names.
     */
    private static function sortKey(string $name): string
    {
        return strtolower(strtr($name, [
            'Å' => 'A', 'á' => 'a', 'ã' => 'a', 'ç' => 'c', 'é' => 'e', 'í' => 'i', 'ô' => 'o', 'ü' => 'u',
        ]));
    }
}
