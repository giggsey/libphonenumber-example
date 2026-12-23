<?php

declare(strict_types=1);

namespace App\Demo;

final class FindResult
{
    /**
     * @param string $code PHP source that performs the search
     * @param list<FoundNumber> $matches
     * @param bool $truncated Whether the search stopped early at the demo's limit
     */
    public function __construct(
        public readonly FindInput $input,
        public readonly string $code,
        public readonly array $matches,
        public readonly bool $truncated,
    ) {}

    /**
     * The text cut into stretches that are part of a match and stretches that are not, in order,
     * ready to be printed with the matches highlighted.
     *
     * @return list<array{text: string, match: int|null}> "match" is an index into $matches
     */
    public function fragments(): array
    {
        $fragments = [];
        $position = 0;

        foreach ($this->matches as $index => $match) {
            if ($match->start > $position) {
                $fragments[] = [
                    'text' => mb_substr($this->input->text, $position, $match->start - $position, 'UTF-8'),
                    'match' => null,
                ];
            }

            $fragments[] = ['text' => $match->rawString, 'match' => $index];
            $position = $match->end;
        }

        $rest = mb_substr($this->input->text, $position, null, 'UTF-8');
        if ($rest !== '') {
            $fragments[] = ['text' => $rest, 'match' => null];
        }

        return $fragments;
    }
}
