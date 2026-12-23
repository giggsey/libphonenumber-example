<?php

declare(strict_types=1);

namespace App\Demo;

use App\Report\Section;
use libphonenumber\NumberParseException;

/**
 * Everything the demo has to say about one input: either a full report or the reason the library
 * refused to parse it.
 */
final class ParseResult
{
    /**
     * @param string $code PHP source that performs the parse
     * @param string $errorExplanation Why the parse failed, in words that say what to do about it
     * @param list<Section> $sections
     * @param list<DiallingRow> $dialling One row per region, empty unless the number is valid
     * @param list<string> $featuredRegions Regions of the dialling table worth showing first
     * @param string $upstreamUrl The same lookup in Google's own demo
     */
    public function __construct(
        public readonly ParseInput $input,
        public readonly string $code,
        public readonly string $upstreamUrl,
        public readonly ?NumberParseException $error = null,
        public readonly string $errorExplanation = '',
        public readonly ?Summary $summary = null,
        public readonly array $sections = [],
        public readonly array $dialling = [],
        public readonly array $featuredRegions = [],
    ) {}

    /**
     * The rows of the dialling table for the featured regions, most relevant first.
     *
     * @return list<DiallingRow>
     */
    public function featuredDialling(): array
    {
        $byRegion = [];
        foreach ($this->dialling as $row) {
            $byRegion[$row->regionCode] = $row;
        }

        $rows = [];
        foreach ($this->featuredRegions as $regionCode) {
            if (isset($byRegion[$regionCode])) {
                $rows[] = $byRegion[$regionCode];
            }
        }

        return $rows;
    }

    /**
     * The name of the NumberParseException constant behind the error, e.g. "NOT_A_NUMBER".
     */
    public function errorType(): string
    {
        if ($this->error === null) {
            return '';
        }

        return match ($this->error->getErrorType()) {
            NumberParseException::INVALID_COUNTRY_CODE => 'INVALID_COUNTRY_CODE',
            NumberParseException::NOT_A_NUMBER => 'NOT_A_NUMBER',
            NumberParseException::TOO_SHORT_AFTER_IDD => 'TOO_SHORT_AFTER_IDD',
            NumberParseException::TOO_SHORT_NSN => 'TOO_SHORT_NSN',
            NumberParseException::TOO_LONG => 'TOO_LONG',
            default => (string) $this->error->getErrorType(),
        };
    }
}
