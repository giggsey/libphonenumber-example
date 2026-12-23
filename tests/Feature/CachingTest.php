<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Library;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Router;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Who may keep a page, and for how long.
 *
 * Every page is the same for everybody, so a cache in front of the site may keep all of them.
 * What a result says depends on the release of the library, so a result lives at an address that
 * names the release, and anything else is sent there first.
 */
final class CachingTest extends TestCase
{
    /**
     * @param TestResponse<Response> $response
     *
     * @return list<string>
     */
    private static function directives(TestResponse $response): array
    {
        $directives = array_map(trim(...), explode(',', (string) $response->headers->get('Cache-Control')));
        sort($directives);

        return $directives;
    }

    private static function versioned(string $address): string
    {
        return $address . '&v=' . Library::version();
    }

    public function testAFormMayBeKeptByAnyoneForAFewMinutes(): void
    {
        foreach (['/', '/find', '/compare', '/as-you-type', '/region'] as $path) {
            $response = $this->get($path);

            $response->assertOk();
            self::assertSame(['max-age=300', 'public', 's-maxage=600'], self::directives($response));
            self::assertMatchesRegularExpression('~^W/"[0-9a-f]{16}"$~', (string) $response->headers->get('ETag'));
            $response->assertHeaderMissing('X-Robots-Tag');
            $response->assertDontSee('name="robots"', false);
        }
    }

    public function testARegionIsKeptLikeAFormAndNeedsNoRelease(): void
    {
        $response = $this->get('/region/GB');

        $response->assertOk();
        self::assertSame(['max-age=300', 'public', 's-maxage=600'], self::directives($response));
    }

    public function testAVisitorWhoAsksTooOftenIsToldToWait(): void
    {
        foreach (range(1, 60) as $ignored) {
            $this->get('/compare')->assertOk();
        }

        $response = $this->get('/compare');

        $response->assertStatus(429);
        $response->assertSee('<h1>Too many requests</h1>', false);
        $response->assertHeader('Retry-After');
        self::assertNotContains('public', self::directives($response));

        // Somebody else is not held up by it
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/compare')->assertOk();
    }

    public function testTheCountryAVisitorSeemsToBeInIsToldToThemAlone(): void
    {
        $response = $this->get('/where', ['CF-IPCountry' => 'gb']);

        $response->assertOk()->assertExactJson(['region' => 'GB']);
        self::assertContains('no-store', self::directives($response));
        self::assertNotContains('public', self::directives($response));

        // Without Cloudflare in front, or where it cannot tell, there is nothing to suggest
        foreach ([[], ['CF-IPCountry' => 'XX'], ['CF-IPCountry' => 'T1'], ['CF-IPCountry' => '<b>'], ['CF-IPCountry' => 'AQ']] as $headers) {
            $this->get('/where', $headers)->assertOk()->assertExactJson(['region' => null]);
        }
    }

    public function testAHalfFilledFormIsNotForSearchEngines(): void
    {
        $response = $this->get('/?phonenumber=&country=GB');

        $response->assertOk();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $response->assertSee('<option value="GB" selected>', false);
        self::assertSame(['max-age=300', 'public', 's-maxage=600'], self::directives($response));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function lookups(): iterable
    {
        yield 'a number' => ['/?phonenumber=%2B441174960123&country=GB'];
        yield 'a text' => ['/find?text=call%200117%20496%200123&country=GB'];
        yield 'two numbers' => ['/compare?first=%2B441174960123&second=0117%20496%200123'];
        yield 'keys' => ['/as-you-type?phonenumber=01174960123&country=GB'];
    }

    #[DataProvider('lookups')]
    public function testAResultMayBeKeptByAnyoneForADay(string $address): void
    {
        $response = $this->get(self::versioned($address));

        $response->assertOk();
        self::assertSame(['max-age=3600', 'public', 's-maxage=86400'], self::directives($response));
        self::assertMatchesRegularExpression('~^W/"[0-9a-f]{16}"$~', (string) $response->headers->get('ETag'));
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    #[DataProvider('lookups')]
    public function testALookupThatDoesNotNameTheReleaseIsSentToTheAddressThatDoes(string $address): void
    {
        $response = $this->get($address);

        $response->assertStatus(302);
        $response->assertHeader('Location', self::versioned($address));
        self::assertContains('no-store', self::directives($response));
        self::assertNotContains('public', self::directives($response));
    }

    #[DataProvider('lookups')]
    public function testALookupThatNamesAnotherReleaseIsSentToThisOne(string $address): void
    {
        // What a link made before the library was updated looks like
        foreach (['&v=1.0.0', '&v=', '&v[]=a'] as $other) {
            $response = $this->get($address . $other);

            $response->assertStatus(302);
            $response->assertHeader('Location', self::versioned($address));
        }
    }

    public function testTheReleaseGoesLastAndWhatElseWasAskedIsKept(): void
    {
        $this->get('/?v=1.0.0&phonenumber=112&country=FR&utm_source=somewhere')
            ->assertHeader('Location', '/?phonenumber=112&country=FR&utm_source=somewhere&v=' . Library::version());
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function oddAddresses(): iterable
    {
        yield 'two slashes' => ['//', 'phonenumber=112', '/?phonenumber=112'];
        yield 'three slashes' => ['///', 'phonenumber=112', '/?phonenumber=112'];
        yield 'a slash too many at the end' => ['/find/', 'text=call%20112', '/find?text=call%20112'];
        yield 'the front controller by name' => ['/index.php/compare', 'first=112&second=112', '/compare?first=112&second=112'];
        yield 'names that are numbers' => ['/', 'phonenumber=112&0=%3Cb%3E&1[]=x', '/?phonenumber=112&0=%3Cb%3E&1%5B0%5D=x'];
        yield 'a line break' => ['/', 'phonenumber=112&x=a%0D%0ASet-Cookie:%20b=c', '/?phonenumber=112&x=a%0D%0ASet-Cookie%3A%20b%3Dc'];
    }

    #[DataProvider('oddAddresses')]
    public function testHoweverALookupWasAddressedItIsSentToThePagesOwnAddress(string $path, string $query, string $expected): void
    {
        // As a web server hands it over, which the helpers for making requests in tests tidy away
        parse_str($query, $parameters);

        $request = new Request($parameters, server: [
            'REQUEST_METHOD' => 'GET',
            'HTTP_HOST' => 'localhost',
            'SCRIPT_NAME' => '/index.php',
            'SCRIPT_FILENAME' => public_path('index.php'),
            'REQUEST_URI' => $path . '?' . $query,
            'QUERY_STRING' => $query,
        ]);

        $response = $this->app->make(Kernel::class)->handle($request);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame(self::versioned($expected), $response->headers->get('Location'));
    }

    public function testAFormWithNothingToLookUpIsNotSentAnywhere(): void
    {
        // An empty form that was sent, release and all
        $this->get('/?phonenumber=&country=&v=1.0.0')->assertOk();
        $this->get('/find?text=&v=' . Library::version())->assertOk();
        $this->get('/compare?first=%2B441174960123&second=')->assertOk();
    }

    public function testAnUnchangedPageIsNotSentAgain(): void
    {
        foreach (['/', self::versioned('/?phonenumber=%2B441174960123')] as $address) {
            $first = $this->get($address);
            $etag = (string) $first->headers->get('ETag');

            $response = $this->get($address, ['If-None-Match' => '"something-else", ' . $etag]);

            $response->assertStatus(304);
            self::assertSame('', $response->getContent());
            $response->assertHeader('ETag', $etag);
            self::assertSame(self::directives($first), self::directives($response));

            $this->get($address, ['If-None-Match' => '"something-else"'])->assertOk();
        }
    }

    public function testWhatCannotBeUsedIsNotKept(): void
    {
        $response = $this->get(self::versioned('/find?text=' . str_repeat('a', 601)));

        $response->assertStatus(422);
        self::assertContains('no-store', self::directives($response));
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function testAnErrorIsNotKept(): void
    {
        $response = $this->get('/nowhere');

        $response->assertNotFound();
        self::assertNotContains('public', self::directives($response));
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function everyKindOfResponse(): iterable
    {
        yield 'a form' => ['GET', '/'];
        yield 'a redirect' => ['GET', '/?phonenumber=%2B441174960123'];
        yield 'a result' => ['GET', '/?phonenumber=%2B441174960123&v=' . Library::version()];
        yield 'another page' => ['GET', '/compare'];
        yield 'a refusal' => ['GET', '/find?text=' . str_repeat('a', 601) . '&v=' . Library::version()];
        yield 'not found' => ['GET', '/nowhere'];
        yield 'not allowed' => ['POST', '/'];
        yield 'the health check' => ['GET', '/up'];
        yield 'where the visitor is' => ['GET', '/where'];
    }

    #[DataProvider('everyKindOfResponse')]
    public function testNothingIsRememberedAboutAVisitor(string $method, string $address): void
    {
        // A cookie would also stop a cache in front of the site from keeping the page
        $response = $this->call($method, $address);

        self::assertSame([], $response->headers->getCookies());
        $response->assertHeaderMissing('Set-Cookie');
    }

    #[DataProvider('everyKindOfResponse')]
    public function testEveryResponseCarriesTheSecurityHeaders(string $method, string $address): void
    {
        $response = $this->call($method, $address);
        $policy = (string) $response->headers->get('Content-Security-Policy');

        self::assertStringContainsString("default-src 'none'", $policy);
        self::assertMatchesRegularExpression("~; script-src 'self' 'nonce-[A-Za-z0-9+/]{24}';~", $policy);
        self::assertStringNotContainsString('unsafe-inline', $policy);
        self::assertStringNotContainsString('http', $policy);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function testTheNonceForCloudflaresScriptIsNeverTheSameTwice(): void
    {
        // Whoever can get text of their own into a page must not be able to know it beforehand
        $policies = [];

        foreach (range(1, 5) as $ignored) {
            $policies[] = (string) $this->get('/')->headers->get('Content-Security-Policy');
        }

        self::assertCount(5, array_unique($policies));
    }

    public function testTheApplicationKeepsNoSessions(): void
    {
        // The HTTP kernel is what tells the router which middleware the pages go through
        $this->app->make(Kernel::class);

        self::assertSame(
            [SubstituteBindings::class],
            $this->app->make(Router::class)->getMiddlewareGroups()['web'],
            'Laravel starts a session, sets cookies and checks form tokens for its pages unless told not to: see bootstrap/app.php.',
        );
    }
}
