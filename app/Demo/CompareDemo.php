<?php

declare(strict_types=1);

namespace App\Demo;

use libphonenumber\PhoneNumberUtil;

use function App\View\php;

/**
 * Tells whether two differently written numbers are the same number, with
 * PhoneNumberUtil::isNumberMatch().
 */
final class CompareDemo
{
    public function __construct(private readonly PhoneNumberUtil $phoneUtil) {}

    public function run(CompareInput $input): CompareResult
    {
        return new CompareResult(
            $input,
            '$phoneUtil->isNumberMatch(' . php($input->first) . ', ' . php($input->second) . ');',
            // Accepts strings as well as PhoneNumber objects, and never throws for strings
            $this->phoneUtil->isNumberMatch($input->first, $input->second),
        );
    }
}
