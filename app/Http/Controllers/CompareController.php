<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Demo\CompareDemo;
use App\Demo\CompareInput;
use Illuminate\Http\Request;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\HttpFoundation\Response;

/**
 * Telling whether two differently written numbers are the same number.
 */
final class CompareController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $input = CompareInput::fromRequest($request);
        $data = ['input' => $input, 'result' => null];

        if ($input->first === '' || $input->second === '') {
            return $this->form($request, 'compare', $data);
        }

        return $this->elsewhere($request)
            ?? $this->result($request, 'compare', ['result' => (new CompareDemo(PhoneNumberUtil::getInstance()))->run($input)] + $data);
    }
}
