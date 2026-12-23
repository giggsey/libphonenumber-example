<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Library;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

use function App\View\result_url;

/**
 * What the three pages show.
 */
final class PagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // An error is a failed test, not a "something went wrong" page to make assertions about
        $this->withoutExceptionHandling();
    }

    /**
     * Asks for a result the way a link on the site does: at the address that names the release.
     *
     * @param array<string, mixed> $input
     *
     * @return TestResponse<Response>
     */
    private function lookup(string $path, array $input): TestResponse
    {
        return $this->get($path . '?' . http_build_query($input + ['v' => Library::version()]));
    }

    public function testTheFrontPageIsAForm(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/html; charset=utf-8');
        $response->assertSee('<h1>Parse a phone number</h1>', false);
        $response->assertSee('<form class="lookup" method="get" action="/">', false);
        $response->assertSee('name="phonenumber"', false);
        self::assertMatchesRegularExpression('~<option value="GB" ?>United Kingdom \(GB\) \+44</option>~', (string) $response->getContent());
    }

    public function testTheFormsWithADefaultRegionLetTheScriptSuggestOne(): void
    {
        // The pages are the same for everybody, so the suggestion is made in the browser
        foreach (['/', '/find', '/as-you-type'] as $path) {
            $this->get($path)->assertSee('<select id="country" name="country" data-suggest-region>', false);
        }

        $this->get('/region')->assertDontSee('data-suggest-region', false);
    }

    public function testEveryFormPassesOnTheReleaseOfTheLibrary(): void
    {
        // So that what it sends goes straight to the address of a result: see CachingTest
        foreach (['/', '/find', '/compare', '/as-you-type'] as $path) {
            $this->get($path)->assertSee('<input type="hidden" name="v" value="' . Library::version() . '">', false);
        }
    }

    public function testEveryPageSaysWhichReleaseOfTheLibraryItRuns(): void
    {
        // .github/scripts/watchdog.sh reads this to tell whether the live site has kept up
        $marker = '<meta name="generator" content="libphonenumber-for-php ' . Library::version() . '">';

        $this->get('/')->assertSee($marker, false);
        $this->get('/find')->assertSee($marker, false);
        $this->lookup('/', ['phonenumber' => '+441174960123'])->assertSee($marker, false);

        $this->withExceptionHandling()->get('/nowhere')->assertNotFound()->assertSee($marker, false);
    }

    public function testThePagesLinkToEachOtherAndSayWhichOneThisIs(): void
    {
        $this->get('/')->assertSee('<li><a href="/" aria-current="page">Parse</a></li>', false);

        $this->get('/find')
            ->assertSee('<li><a href="/">Parse</a></li>', false)
            ->assertSee('<li><a href="/find" aria-current="page">Find in text</a></li>', false)
            ->assertSee('<li><a href="/compare">Compare</a></li>', false)
            ->assertSee('<li><a href="/as-you-type">As you type</a></li>', false)
            ->assertSee('<li><a href="/region">Regions</a></li>', false);
    }

    public function testNoPageNeedsInlineScriptOrStyle(): void
    {
        $pages = [
            $this->get('/'),
            $this->get('/find'),
            $this->get('/compare'),
            $this->lookup('/', ['phonenumber' => '+441174960123']),
        ];

        foreach ($pages as $response) {
            $body = (string) $response->getContent();

            self::assertDoesNotMatchRegularExpression('~<script(?![^>]*\ssrc=)~i', $body);
            self::assertDoesNotMatchRegularExpression('~<style|\sstyle=|\son[a-z]+=~i', $body);
        }
    }

    public function testAssetsAreLinkedWithAFingerprint(): void
    {
        $body = (string) $this->get('/')->getContent();

        self::assertMatchesRegularExpression('~<link rel="stylesheet" href="/assets/app\.css\?v=[0-9a-f]{10}">~', $body);
        self::assertMatchesRegularExpression('~<script src="/assets/app\.js\?v=[0-9a-f]{10}" defer></script>~', $body);

        // Not deferred, and ahead of the stylesheet: it has to run before anything is drawn
        self::assertMatchesRegularExpression('~<script src="/assets/theme\.js\?v=[0-9a-f]{10}"></script>\s*<link rel="stylesheet"~', $body);
        self::assertMatchesRegularExpression('~<link rel="icon" href="/assets/favicon\.svg\?v=[0-9a-f]{10}"~', $body);
    }

    public function testTheColourSchemeCanBeChosenWhereScriptsRun(): void
    {
        // Hidden until the script that makes it work has run, and on the system's scheme until then
        $this->get('/')
            ->assertSee('<div class="theme" role="group" aria-label="Colour scheme" data-theme-switch hidden>', false)
            ->assertSee('<button type="button" data-theme-choice="system" aria-pressed="true">System</button>', false)
            ->assertSee('<button type="button" data-theme-choice="light" aria-pressed="false">Light</button>', false)
            ->assertSee('<button type="button" data-theme-choice="dark" aria-pressed="false">Dark</button>', false)
            ->assertDontSee('data-theme="', false);
    }

    public function testANumberIsFormattedKeyByKey(): void
    {
        $response = $this->lookup('/as-you-type', ['phonenumber' => '6502530000', 'country' => 'US']);

        $response->assertOk();
        $response->assertSee('<p class="summary-number">(650) 253-0000</p>', false);
        $response->assertSee('getAsYouTypeFormatter</span>(<span class="tok-str">&#039;US&#039;</span>)', false);

        // One row for every key, each with what the field would show by then
        self::assertSame(10, substr_count((string) $response->getContent(), '<span class="call-method">inputDigit</span>'));
        $response->assertSee('<span class="val val-str">650-253</span>', false);
        $response->assertSee('<span class="val val-str">(650) 253-00</span>', false);

        // And on to everything else about the number
        $response->assertSee('href="/?phonenumber=6502530000&amp;country=US&amp;v=' . Library::version() . '"', false);
    }

    public function testANumberCanBeTypedWithoutSayingWhere(): void
    {
        $response = $this->lookup('/as-you-type', ['phonenumber' => '+441174960123']);

        $response->assertOk();
        $response->assertSee('<p class="summary-number">+44 117 496 0123</p>', false);
        $response->assertSee('getAsYouTypeFormatter</span>(<span class="tok-str">&#039;ZZ&#039;</span>)', false);
    }

    public function testOnlySoManyKeysAreFollowed(): void
    {
        $response = $this->lookup('/as-you-type', ['phonenumber' => str_repeat('1', 500), 'country' => 'GB']);

        $response->assertOk();
        self::assertSame(40, substr_count((string) $response->getContent(), '<span class="call-method">inputDigit</span>'));
    }

    public function testEveryRegionIsListedAndLeadsToItsPage(): void
    {
        $response = $this->get('/region');

        $response->assertOk();
        $response->assertSee('<h1>Look up a region</h1>', false);
        $response->assertSee('<form class="lookup lookup-region" method="get" action="/region">', false);
        $response->assertSee('<a href="/region/GB">', false);
        self::assertGreaterThan(240, substr_count((string) $response->getContent(), '<span class="entry-name">'));
    }

    public function testARegionIsShownWithItsNumbers(): void
    {
        // The form sends ?country=, and so did older links: both lead to the region's own address
        $this->get('/region?country=gb&v=1.0.0')->assertStatus(301)->assertHeader('Location', 'http://localhost/region/GB');
        $this->get('/region/gb')->assertStatus(301)->assertHeader('Location', 'http://localhost/region/GB');

        $response = $this->get('/region/GB');

        $response->assertOk();
        $response->assertSee('<title>United Kingdom · Regions · libphonenumber-for-php demo</title>', false);
        $response->assertSee('<p class="summary-number summary-name">United Kingdom</p>', false);
        $response->assertSee('<option value="GB" selected>', false);
        $response->assertSee('<a href="/region/JE">Jersey</a>', false);

        // A page worth finding: search engines may list it, under one address
        $response->assertHeaderMissing('X-Robots-Tag');
        $response->assertDontSee('name="robots"', false);
        $response->assertSee('<link rel="canonical" href="http://localhost/region/GB">', false);
        $response->assertSee('<li><a href="/region" aria-current="page">Regions</a></li>', false);

        foreach (['region', 'examples', 'short-numbers'] as $id) {
            $response->assertSee('<section class="report" id="' . $id . '">', false);
        }

        // An example of a mobile, which leads to everything about that number
        $response->assertSee('<span class="tok-name">PhoneNumberType</span>::<span class="tok-const">MOBILE</span>', false);
        self::assertMatchesRegularExpression(
            '~<a class="val val-number" href="/\?phonenumber=%2B447\d+&amp;v=[0-9.]+">\+44 7[\d ]+</a> <span class="note">07[\d ]+</span>~',
            (string) $response->getContent(),
        );
    }

    public function testARegionTheLibraryDoesNotKnowGetsTheList(): void
    {
        foreach (['XX', 'AQ', '001', 'United Kingdom'] as $unknown) {
            $response = $this->lookup('/region', ['country' => $unknown]);

            $response->assertOk();
            $response->assertSee('Every region');
            $response->assertDontSee('summary-name', false);

            // And has no page of its own
            $this->withExceptionHandling()->get('/region/' . rawurlencode($unknown))->assertNotFound();
        }
    }

    public function testAParsedNumbersCountryLeadsToItsRegion(): void
    {
        $this->lookup('/', ['phonenumber' => '+441174960123'])
            ->assertSee('<dd><a href="/region/GB">United Kingdom</a> <span class="fact-extra">+44</span></dd>', false);

        // A number that belongs to no country has nowhere to lead
        $this->lookup('/', ['phonenumber' => '+800 1234 5678'])->assertDontSee('href="/region/', false);
    }

    public function testAParsedNumberIsReportedInFull(): void
    {
        $response = $this->lookup('/', ['phonenumber' => '0117 496 0123', 'country' => 'GB']);

        $response->assertOk();
        $response->assertSee('<title>0117 496 0123 · libphonenumber-for-php demo</title>', false);
        $response->assertSee('<p class="summary-number">+44 117 496 0123</p>', false);
        $response->assertSee('Valid number');
        $response->assertSee('Bristol');

        // One section for each part of the library the old demo showed
        foreach (['parsed-number', 'validation', 'information', 'formatting', 'short-numbers', 'geocoding', 'carrier', 'time-zones', 'examples', 'dialling'] as $id) {
            $response->assertSee('<section class="report" id="' . $id . '">', false);
        }

        $response->assertSee('tel:+44-117-496-0123');

        // It keeps what was typed, and says why the reader probably need not
        $response->assertSee('<span class="val val-str">0117 496 0123</span>', false);
        $response->assertSee('Most code only needs <code>parse()</code>.', false);
        $response->assertSee('Europe/London');
    }

    public function testLinksToTheOldDemoStillWork(): void
    {
        // The parameters as the old demo wrote them, lower case region and all. A redirect from
        // the old address brings them here without the release, which is then added.
        $old = ['phonenumber' => '030 123456', 'country' => 'de', 'language' => 'de', 'region' => 'DE'];

        $this->get('/?' . http_build_query($old))->assertRedirect('/?' . http_build_query($old + ['v' => Library::version()], '', '&', PHP_QUERY_RFC3986));

        $response = $this->lookup('/', $old);

        $response->assertOk();
        $response->assertSee('<p class="summary-number">+49 30 123456</p>', false);
        $response->assertSee('Deutschland');
        $response->assertSee('Berlin');
        $response->assertSee(
            'getDescriptionForNumber</a><span class="call-arguments">(<span class="tok-var">$number</span>, '
                . '<span class="tok-str">&#039;de&#039;</span>, <span class="tok-str">&#039;DE&#039;</span>)',
            false,
        );
    }

    public function testInputTheLibraryCannotParseIsExplainedNotAnError(): void
    {
        $response = $this->lookup('/', ['phonenumber' => '0161 496 0000']);

        $response->assertOk();
        $response->assertSee('Not a phone number');
        $response->assertSee('Pick a default region');
        $response->assertSee('NumberParseException');
        $response->assertSee('INVALID_COUNTRY_CODE');
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function hostileInput(): iterable
    {
        $markup = '<script>alert(1)</script><img src=x onerror=alert(2)>"\'{{ 7 * 7 }}';

        yield 'a number' => ['/', ['phonenumber' => $markup]];
        yield 'every parse field' => ['/', ['phonenumber' => '+441174960123' . $markup, 'country' => $markup, 'language' => $markup, 'region' => $markup]];
        yield 'a text to search' => ['/find', ['text' => 'Call +44 117 496 0123 ' . $markup, 'country' => $markup, 'leniency' => $markup]];
        yield 'numbers to compare' => ['/compare', ['first' => $markup, 'second' => '+441174960123' . $markup]];
        yield 'keys to type' => ['/as-you-type', ['phonenumber' => $markup, 'country' => $markup]];
        yield 'a region' => ['/region', ['country' => $markup]];
        yield 'the release' => ['/', ['phonenumber' => '+441174960123', 'v' => $markup]];
    }

    /**
     * @param array<string, mixed> $input
     */
    #[DataProvider('hostileInput')]
    public function testMarkupInInputIsShownAsTextNeverRun(string $path, array $input): void
    {
        $response = $this->followingRedirects()->lookup($path, $input);

        $response->assertOk();
        $response->assertDontSee('<script>alert', false);
        $response->assertDontSee('<img src=x', false);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function awkwardInput(): iterable
    {
        yield 'arrays where text is expected' => ['/', ['phonenumber' => ['a', 'b'], 'country' => ['GB']]];
        yield 'an array for the release' => ['/', ['phonenumber' => '+441174960123', 'v' => ['a', 'b']]];
        yield 'bytes that are not UTF-8' => ['/', ['phonenumber' => "+44 117 \xff\xfe 496 0123"]];
        yield 'control characters' => ['/', ['phonenumber' => "+44 117\x00496\r\n0123\x1b[31m"]];
        yield 'something very long' => ['/', ['phonenumber' => str_repeat('9', 100000)]];
        yield 'only spaces' => ['/', ['phonenumber' => "  \t "]];
        yield 'a region that does not exist' => ['/', ['phonenumber' => '0117 496 0123', 'country' => 'XX', 'region' => 'ZZ']];
        yield 'the region for non-geographic numbers' => ['/', ['phonenumber' => '+800 1234 5678', 'country' => '001']];
        yield 'a language nobody speaks' => ['/', ['phonenumber' => '+441174960123', 'language' => 'xx-Yyyy-ZZ']];
        yield 'a short number with no region' => ['/', ['phonenumber' => '999']];
        yield 'a number with every kind of digit' => ['/', ['phonenumber' => '+４４ １１７ ٤٩٦ ०१२३']];
        yield 'a long text to search' => ['/find', ['text' => str_repeat('0117 496 0123 ', 300)]];
        yield 'arrays to search and compare' => ['/find', ['text' => ['a'], 'leniency' => ['VALID']]];
        yield 'nothing to compare with' => ['/compare', ['first' => '+441174960123']];
        yield 'keys that are not on a phone' => ['/as-you-type', ['phonenumber' => '☎ Zoë📞 +４４ ٤٩٦', 'country' => 'XX']];
        yield 'an array of keys' => ['/as-you-type', ['phonenumber' => ['1', '2'], 'country' => ['GB']]];
        yield 'an array of regions' => ['/region', ['country' => ['GB', 'US']]];
    }

    /**
     * @param array<string, mixed> $input
     */
    #[DataProvider('awkwardInput')]
    public function testAwkwardInputIsHandledWithoutFallingOver(string $path, array $input): void
    {
        $response = $this->followingRedirects()->lookup($path, $input);

        self::assertContains($response->getStatusCode(), [200, 422]);
        self::assertTrue(mb_check_encoding((string) $response->getContent(), 'UTF-8'));
    }

    public function testNumbersAreFoundInAText(): void
    {
        $response = $this->lookup('/find', [
            'text' => "Ring 0117 496 0123 before 17:30,\nor +1 212-555-0123 after.",
            'country' => 'GB',
        ]);

        $response->assertOk();
        $response->assertSee('2 phone numbers found');
        $response->assertSee('<mark><a href="#match-1">0117 496 0123</a></mark>', false);
        $response->assertSee('<mark><a href="#match-2">+1 212-555-0123</a></mark>', false);
        $response->assertDontSee('<mark><a href="#match-3">', false);

        // Each one links to everything the library says about it
        $response->assertSee('href="/?phonenumber=%2B441174960123&amp;v=' . Library::version() . '"', false);
    }

    public function testATextTooLongToSearchIsSentBackWithTheReason(): void
    {
        $response = $this->lookup('/find', ['text' => str_repeat('a', 601)]);

        $response->assertStatus(422);
        $response->assertSee('too long for the demo');
        $response->assertDontSee('phone numbers found');
    }

    public function testTwoNumbersAreCompared(): void
    {
        $response = $this->lookup('/compare', ['first' => '+44 117 496 0123', 'second' => '0117 496 0123']);

        $response->assertOk();
        $response->assertSee('The same number, as far as can be told');
        self::assertMatchesRegularExpression(
            '~<tr class="is-returned" aria-current="true">\s*<th scope="row"><span class="val val-enum"><span class="val-type">MatchType::</span><wbr>NSN_MATCH~',
            (string) $response->getContent(),
        );
    }

    public function testTheOtherPagesAreFormsToo(): void
    {
        $this->get('/find')->assertOk()
            ->assertSee('<h1>Find phone numbers in text</h1>', false)
            ->assertSee('<form class="lookup lookup-text" method="get" action="/find">', false);

        $this->get('/compare')->assertOk()
            ->assertSee('<h1>Compare two phone numbers</h1>', false)
            ->assertSee('<form class="lookup lookup-pair" method="get" action="/compare">', false);

        $this->get('/as-you-type')->assertOk()
            ->assertSee('<h1>Format a number as it is typed</h1>', false)
            ->assertSee('<form class="lookup" method="get" action="/as-you-type">', false);
    }

    public function testTheThingsToTryLeadStraightToResults(): void
    {
        $this->get('/')->assertSee('href="' . e(result_url('parse', ['phonenumber' => '07400 123456', 'country' => 'GB'])) . '"', false);
        $this->get('/compare')->assertSee('href="' . e(result_url('compare', ['first' => '+44 117 496 0123', 'second' => '0117 496 0123'])) . '"', false);

        self::assertSame(
            '/?phonenumber=%2B44%20117%20496%200123&country=GB&v=' . Library::version(),
            result_url('parse', ['phonenumber' => '+44 117 496 0123', 'country' => 'GB', 'language' => '', 'region' => '']),
        );
        self::assertSame('/find?text=a%26b%3Dc%23d&v=' . Library::version(), result_url('find', ['text' => 'a&b=c#d']));
    }

    public function testAnAddressThatIsNotAPageIsNotFound(): void
    {
        $response = $this->withExceptionHandling()->get('/admin');

        $response->assertNotFound();
        $response->assertSee('<h1>Page not found</h1>', false);
        $response->assertSee('<title>Page not found · libphonenumber-for-php demo</title>', false);
        $response->assertSee('<li><a href="/find">Find phone numbers in text</a></li>', false);
    }

    public function testHeadGetsTheHeadersWithoutTheBody(): void
    {
        $response = $this->call('HEAD', '/');

        $response->assertOk();
        self::assertSame('', $response->getContent());
        self::assertNotNull($response->headers->get('ETag'));
    }

    public function testNothingCanBeSentToThePages(): void
    {
        foreach (['POST', 'PUT', 'DELETE', 'PATCH'] as $method) {
            $response = $this->withExceptionHandling()->call($method, '/', ['phonenumber' => '+441174960123']);

            $response->assertStatus(405);
            $response->assertHeader('Allow', 'GET, HEAD');
        }
    }
}
