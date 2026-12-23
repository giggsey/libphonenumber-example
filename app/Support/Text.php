<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Text that somebody typed into a form, made safe to work with.
 *
 * Whatever comes out is a valid UTF-8 string of a bounded length with control characters gone,
 * so that nothing further in has to cope with arrays, nulls or broken byte sequences sent by a
 * client.
 */
final class Text
{
    /**
     * The longest value accepted for any one field, in bytes. Web servers cap a whole URL at about
     * 8 KB, so this only ever bites on deliberately oversized requests.
     */
    private const MAX_BYTES = 4096;

    /**
     * A value that belongs on one line, trimmed. An empty string for anything that is not text.
     */
    public static function line(mixed $value): string
    {
        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', self::scrub($value)));
    }

    /**
     * A value that may run over several lines, trimmed.
     */
    public static function block(mixed $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", self::scrub($value));

        return trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', '', $value));
    }

    private static function scrub(mixed $value): string
    {
        if (!is_string($value) || $value === '') {
            return '';
        }

        // Cut before scrubbing: a multibyte character split by the cut is then repaired with the rest
        return mb_scrub(substr($value, 0, self::MAX_BYTES), 'UTF-8');
    }
}
