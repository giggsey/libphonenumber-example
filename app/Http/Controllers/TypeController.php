<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Demo\Regions;
use App\Demo\TypeDemo;
use App\Demo\TypeInput;
use Illuminate\Http\Request;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\HttpFoundation\Response;

/**
 * Formatting a number while it is being typed.
 */
final class TypeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $input = TypeInput::fromRequest($request);
        $phoneUtil = PhoneNumberUtil::getInstance();
        $data = ['input' => $input, 'regions' => new Regions($phoneUtil), 'result' => null];

        if ($input->number === '') {
            return $this->form($request, 'type', $data);
        }

        return $this->elsewhere($request)
            ?? $this->result($request, 'type', ['result' => (new TypeDemo($phoneUtil))->run($input)] + $data);
    }
}
