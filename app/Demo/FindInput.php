<?php

declare(strict_types=1);

namespace App\Demo;

use App\Support\Text;
use Illuminate\Http\Request;

/**
 * A piece of text to search for phone numbers.
 */
final class FindInput
{
    /**
     * Longest text accepted, in characters. Searches are GET requests so that results can be
     * linked to, and this keeps even a text made entirely of multibyte characters inside the 8 KB
     * that web servers allow for a URL.
     */
    public const MAX_LENGTH = 600;

    public const LENIENCIES = ['POSSIBLE', 'VALID', 'STRICT_GROUPING', 'EXACT_GROUPING'];

    public const DEFAULT_LENIENCY = 'VALID';

    /**
     * @param string|null $defaultRegion Region to assume for numbers written without a country code
     * @param string $leniency One of self::LENIENCIES
     */
    public function __construct(
        public readonly string $text,
        public readonly ?string $defaultRegion = null,
        public readonly string $leniency = self::DEFAULT_LENIENCY,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $leniency = strtoupper(Text::line($request->query('leniency')));

        return new self(
            Text::block($request->query('text')),
            ParseInput::region(Text::line($request->query('country'))),
            in_array($leniency, self::LENIENCIES, true) ? $leniency : self::DEFAULT_LENIENCY,
        );
    }

    public function isTooLong(): bool
    {
        return mb_strlen($this->text, 'UTF-8') > self::MAX_LENGTH;
    }
}
