<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Library;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Throwable;

/**
 * Says whether this copy of the demo works, by asking it for every page.
 *
 * It needs no development dependencies, no web server and nothing else running, so it can be
 * one of the commands of a build: on Laravel Cloud a build that fails is not deployed, and the
 * version that was live stays live.
 */
final class CheckDemo extends Command
{
    protected $signature = 'demo:check';

    protected $description = 'Check that this copy of the demo works, by asking it for every page';

    private int $failures = 0;

    /**
     * @param Kernel $kernel Not used, but it is what tells the router about the middleware
     */
    public function handle(Kernel $kernel, Router $router): int
    {
        $version = Library::version();

        $this->page($router, 'parse form', '/', 200, ['name="phonenumber"', 'United Kingdom (GB) +44']);
        $this->page($router, 'find form', '/find', 200, ['name="text"']);
        $this->page($router, 'compare form', '/compare', 200, ['name="first"', 'name="second"']);
        $this->page($router, 'as-you-type form', '/as-you-type', 200, ['name="phonenumber"']);
        $this->page($router, 'every region', '/region', 200, ['United Kingdom', 'href="/region?country=GB&amp;v=' . $version . '"']);

        // What to look for is worked out with the library rather than written down here, so that
        // no change to the phone number metadata can make a working copy look broken
        $phoneUtil = PhoneNumberUtil::getInstance();
        $example = $phoneUtil->getExampleNumber('GB');

        if ($example === null) {
            $this->report('an example number for GB', 'the library has none');

            return self::FAILURE;
        }

        $e164 = $phoneUtil->format($example, PhoneNumberFormat::E164);
        $international = $phoneUtil->format($example, PhoneNumberFormat::INTERNATIONAL);
        $national = $phoneUtil->format($example, PhoneNumberFormat::NATIONAL);

        $this->page($router, 'a lookup is sent to the address for this release', '/?' . http_build_query(['phonenumber' => $e164]), 302, []);

        $this->page($router, 'parse an international number', '/?' . http_build_query(['phonenumber' => $e164, 'v' => $version]), 200, [
            $international,
            'id="formatting"',
            'id="dialling"',
        ]);
        $this->page($router, 'parse a national number', '/?' . http_build_query(['phonenumber' => $national, 'country' => 'GB', 'v' => $version]), 200, [
            $international,
            'id="validation"',
        ]);
        $this->page($router, 'parse in another language', '/?' . http_build_query(['phonenumber' => $e164, 'language' => 'de', 'region' => 'DE', 'v' => $version]), 200, [
            'id="geocoding"',
        ]);
        $this->page($router, 'parse a short number', '/?' . http_build_query(['phonenumber' => '112', 'country' => 'FR', 'v' => $version]), 200, [
            'id="short-numbers"',
        ]);
        $this->page($router, 'parse something that is not a number', '/?' . http_build_query(['phonenumber' => 'not a number', 'v' => $version]), 200, [
            'NumberParseException',
        ]);
        $this->page($router, 'find numbers in a text', '/find?' . http_build_query(['text' => 'Call ' . $national . ' today', 'country' => 'GB', 'v' => $version]), 200, [
            '<mark><a href="#match-1">' . $national . '</a></mark>',
        ]);
        $this->page($router, 'compare two numbers', '/compare?' . http_build_query(['first' => $e164, 'second' => $national, 'v' => $version]), 200, [
            'NSN_MATCH',
        ]);

        $this->page($router, 'type a number key by key', '/as-you-type?' . http_build_query(['phonenumber' => $phoneUtil->getNationalSignificantNumber($example), 'country' => 'GB', 'v' => $version]), 200, [
            'inputDigit',
            'id="keys"',
        ]);

        $this->page($router, 'look up a region', '/region?' . http_build_query(['country' => 'GB', 'v' => $version]), 200, [
            $international,
            'id="examples"',
            'id="short-numbers"',
        ]);

        // The pages for when something is wrong, which have to work when little else does
        foreach (['errors.404' => 'Page not found', 'errors.500' => 'Something went wrong'] as $view => $heading) {
            $this->report('error page ' . substr($view, -3), $this->problemWithView($view, $heading));
        }

        // Every file the pages and the stylesheet point at has to be there too
        $stylesheet = (string) @file_get_contents(public_path('assets/app.css'));
        preg_match_all('~url\("?(fonts/[^")]+)"?\)~', $stylesheet, $fonts);

        foreach (['app.css', 'app.js', 'theme.js', 'favicon.svg', ...array_unique($fonts[1])] as $file) {
            $path = public_path('assets/' . $file);

            $this->report('asset ' . $file, is_file($path) && filesize($path) > 0 ? '' : 'missing or empty');
        }

        $this->newLine();
        $this->line(Library::PACKAGE . ' ' . $version . ' on PHP ' . PHP_VERSION);

        if ($this->failures > 0) {
            $this->line($this->failures . ($this->failures === 1 ? ' check' : ' checks') . ' failed.');

            return self::FAILURE;
        }

        $this->line('Everything works.');

        return self::SUCCESS;
    }

    /**
     * Asks for one page and reports what is wrong with the answer, if anything.
     *
     * @param list<string> $expected Pieces of text that have to be on the page
     */
    private function page(Router $router, string $what, string $address, int $status, array $expected): void
    {
        $request = Request::create($address);

        // As the HTTP kernel would, so that a controller is handed this request and no other
        $this->laravel->instance('request', $request);
        Facade::clearResolvedInstance('request');

        try {
            $response = $router->dispatch($request);
        } catch (Throwable $exception) {
            $this->report($what, $exception::class . ': ' . $exception->getMessage());

            return;
        }

        if ($response->getStatusCode() !== $status) {
            $this->report($what, 'status ' . $response->getStatusCode() . ' instead of ' . $status);

            return;
        }

        foreach ($expected as $text) {
            if (!str_contains((string) $response->getContent(), $text)) {
                $this->report($what, 'the page does not contain ' . $text);

                return;
            }
        }

        $this->report($what, '');
    }

    /**
     * @param view-string $view
     */
    private function problemWithView(string $view, string $expected): string
    {
        try {
            return str_contains(view($view)->render(), $expected) ? '' : 'the page does not contain ' . $expected;
        } catch (Throwable $exception) {
            return $exception::class . ': ' . $exception->getMessage();
        }
    }

    /**
     * @param string $problem What is wrong, or nothing when the check passed
     */
    private function report(string $what, string $problem): void
    {
        if ($problem === '') {
            $this->line('ok    ' . $what);

            return;
        }

        $this->line('FAIL  ' . $what . ' (' . $problem . ')');
        $this->failures++;
    }
}
