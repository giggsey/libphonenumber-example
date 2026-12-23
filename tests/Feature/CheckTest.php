<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * What a build runs before a new version is let anywhere near a visitor: see the README.
 */
final class CheckTest extends TestCase
{
    public function testACopyIsCheckedByAskingItForEveryPage(): void
    {
        self::assertSame(0, Artisan::call('demo:check'));

        $said = Artisan::output();

        self::assertStringContainsString('ok    parse an international number', $said);
        self::assertStringContainsString('ok    look up a region', $said);
        self::assertStringContainsString('ok    error page 500', $said);
        self::assertStringContainsString('Everything works.', $said);
        self::assertStringNotContainsString('FAIL', $said);
    }

    public function testTheHostCanAskWhetherTheApplicationIsUp(): void
    {
        // Laravel Cloud asks this of a new deployment before sending it any visitors
        $response = $this->get('/up');

        $response->assertOk();
        self::assertStringNotContainsString('public', (string) $response->headers->get('Cache-Control'));
        self::assertSame([], $response->headers->getCookies());
    }
}
