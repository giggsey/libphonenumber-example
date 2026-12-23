<?php

declare(strict_types=1);

namespace App\Demo;

/**
 * The one-line answer to "is this a real phone number?".
 */
enum Verdict: string
{
    case Valid = 'valid';
    case ValidShortNumber = 'short';
    case PossibleOnly = 'possible';
    case NotPossible = 'impossible';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Valid number',
            self::ValidShortNumber => 'Valid short number',
            self::PossibleOnly => 'Possible, but not valid',
            self::NotPossible => 'Not a possible number',
        };
    }
}
