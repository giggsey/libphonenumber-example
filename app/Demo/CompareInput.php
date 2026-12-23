<?php

declare(strict_types=1);

namespace App\Demo;

use App\Support\Text;
use Illuminate\Http\Request;

/**
 * Two phone numbers to compare with each other.
 */
final class CompareInput
{
    public function __construct(
        public readonly string $first,
        public readonly string $second,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(Text::line($request->query('first')), Text::line($request->query('second')));
    }
}
