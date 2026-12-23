<?php

declare(strict_types=1);

namespace App\Demo;

use App\Support\Text;
use Illuminate\Http\Request;

/**
 * A phone number to be typed in one key at a time, and where it is being typed.
 */
final class TypeInput
{
    /**
     * The most keys that are followed. No phone number comes near it, and every key is a row of
     * the result.
     */
    public const MAX_LENGTH = 40;

    /**
     * @param string $number What is typed, at most self::MAX_LENGTH characters of it
     * @param string|null $region Where it is typed, which decides how a national number is laid out
     */
    public function __construct(
        public readonly string $number,
        public readonly ?string $region = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            mb_substr(Text::line($request->query('phonenumber')), 0, self::MAX_LENGTH, 'UTF-8'),
            ParseInput::region(Text::line($request->query('country'))),
        );
    }
}
