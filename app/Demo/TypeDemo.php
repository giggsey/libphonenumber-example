<?php

declare(strict_types=1);

namespace App\Demo;

use App\Report\Section;
use libphonenumber\PhoneNumberUtil;

use function App\View\php;

/**
 * Formats a number while it is being typed, with AsYouTypeFormatter: every key that is pressed
 * goes to inputDigit(), which answers with what to show in the field now.
 */
final class TypeDemo
{
    public function __construct(private readonly PhoneNumberUtil $phoneUtil) {}

    public function run(TypeInput $input): TypeResult
    {
        // Without a region the formatter can still follow a number that starts with a "+"
        $region = $input->region ?? PhoneNumberUtil::UNKNOWN_REGION;

        $formatter = $this->phoneUtil->getAsYouTypeFormatter($region);
        $keys = new Section('keys', 'Key by key', 'AsYouTypeFormatter', '$formatter');
        $formatted = '';

        foreach (mb_str_split($input->number, 1, 'UTF-8') as $key) {
            $formatted = $formatter->inputDigit($key);
            $keys->add('inputDigit', php($key), $formatted);
        }

        $code = '$formatter = $phoneUtil->getAsYouTypeFormatter(' . php($region) . ");\n\n"
            . 'foreach (mb_str_split(' . php($input->number) . ') as $key) {' . "\n"
            . '    $formatted = $formatter->inputDigit($key);' . "\n"
            . '}';

        return new TypeResult($input, $code, $formatted, $keys);
    }
}
