<?php

declare(strict_types=1);

namespace App\Demo;

use App\Support\Text;
use Illuminate\Http\Request;

/**
 * What the visitor asked to have parsed.
 *
 * The query string parameter names are the ones the demo has always used, so that existing links
 * to it keep working.
 */
final class ParseInput
{
    public const DEFAULT_LANGUAGE = 'en';

    /**
     * @param string $number The phone number exactly as typed
     * @param string|null $defaultRegion Region to assume when the number has no country code
     * @param string $language Language for place, carrier and country names
     * @param string|null $userRegion Where the person reading the place name is
     */
    public function __construct(
        public readonly string $number,
        public readonly ?string $defaultRegion = null,
        public readonly string $language = self::DEFAULT_LANGUAGE,
        public readonly ?string $userRegion = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            Text::line($request->query('phonenumber')),
            self::region(Text::line($request->query('country'))),
            self::language(Text::line($request->query('language'))),
            self::region(Text::line($request->query('region'))),
        );
    }

    /**
     * A two-letter region code in upper case, or null for anything else.
     */
    public static function region(string $value): ?string
    {
        $value = strtoupper($value);

        return preg_match('/^[A-Z]{2}\z/', $value) === 1 ? $value : null;
    }

    /**
     * A language tag such as "en", "pt_BR" or "zh-Hant", or English for anything else.
     */
    public static function language(string $value): string
    {
        return preg_match('/^[A-Za-z]{2,3}(?:[-_][A-Za-z0-9]{2,8}){0,2}\z/', $value) === 1
            ? $value
            : self::DEFAULT_LANGUAGE;
    }

    /**
     * The query string that leads back to this input.
     *
     * @return array<string, string>
     */
    public function query(): array
    {
        return [
            'phonenumber' => $this->number,
            'country' => $this->defaultRegion ?? '',
            'language' => $this->language === self::DEFAULT_LANGUAGE ? '' : $this->language,
            'region' => $this->userRegion ?? '',
        ];
    }
}
