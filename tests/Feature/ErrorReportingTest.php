<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Library;
use Tests\TestCase;

/**
 * What Sentry is told, once it has been given somewhere to tell it: see config/sentry.php.
 */
final class ErrorReportingTest extends TestCase
{
    public function testAReportSaysWhichReleaseOfTheLibraryItIsAbout(): void
    {
        self::assertSame('libphonenumber-for-php@' . Library::version(), config('sentry.release'));
    }

    public function testOnlyErrorsAreSentUnlessMoreIsAskedFor(): void
    {
        // Traces would tell Sentry the address of ordinary requests, and so the numbers looked up
        self::assertNull(config('sentry.traces_sample_rate'));
        self::assertNull(config('sentry.profiles_sample_rate'));
        self::assertFalse(config('sentry.send_default_pii'));
        self::assertNotContains('sentry_logs', (array) config('logging.channels.stack.channels'));
    }
}
