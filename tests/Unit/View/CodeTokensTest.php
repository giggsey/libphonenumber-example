<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function App\View\code_tokens;
use function App\View\php;

/**
 * How code shown on the pages is taken apart. What the template makes of the parts is in
 * Tests\Feature\TemplatesTest.
 */
final class CodeTokensTest extends TestCase
{
    public function testWhatIsCalledAndWhatIsPassedInAreToldApart(): void
    {
        self::assertSame(
            [
                ['var', '$phoneUtil'], [null, ' '], [null, '='], [null, ' '], ['name', 'PhoneNumberUtil'], [null, '::'],
                ['call', 'getInstance'], [null, '('], [null, ')'], [null, ';'], [null, "\n"],
                ['var', '$number'], [null, ' '], [null, '='], [null, ' '], ['var', '$phoneUtil'], [null, '->'],
                ['call', 'parse'], [null, '('], ['str', "'0117 496 0123'"], [null, ','], [null, ' '], ['str', "'GB'"], [null, ')'], [null, ';'],
            ],
            code_tokens("\$phoneUtil = PhoneNumberUtil::getInstance();\n\$number = \$phoneUtil->parse('0117 496 0123', 'GB');"),
        );
    }

    public function testConstantsNumbersAndLiteralsAreToldApart(): void
    {
        self::assertSame(
            [['var', '$number'], [null, ','], [null, ' '], ['name', 'PhoneNumberFormat'], [null, '::'], ['const', 'E164']],
            code_tokens('$number, PhoneNumberFormat::E164'),
        );
        self::assertSame(
            [['num', '44'], [null, ','], [null, ' '], ['lit', 'null'], [null, ','], [null, ' '], ['lit', 'true'], [null, ','], [null, ' '], ['lit', 'FALSE']],
            code_tokens('44, null, true, FALSE'),
        );
        self::assertSame(
            [['name', 'Leniency'], [null, '::'], ['call', 'VALID'], [null, '('], [null, ')']],
            code_tokens('Leniency::VALID()'),
        );
        self::assertSame(
            [['kw', 'new'], [null, ' '], ['call', 'Foo'], [null, '('], ['num', '1.5'], [null, ')'], [null, ';'], [null, ' '], ['comment', '// why']],
            code_tokens('new Foo(1.5); // why'),
        );
    }

    public function testACallIsRecognisedAcrossWhitespaceAndComments(): void
    {
        self::assertContains(['call', 'parse'], code_tokens('$phoneUtil->parse /* later */ ($number)'));
        self::assertContains(['const', 'E164'], code_tokens('PhoneNumberFormat :: E164'));
    }

    public function testTextTypedIntoTheDemoStaysInOnePiece(): void
    {
        $typed = "it's </code></pre><script>alert(1)</script> ?> <?php \$x {\$y} {{ \$z }} @php \\ \"\nsecond line";

        self::assertSame(
            [['var', '$phoneUtil'], [null, '->'], ['call', 'parse'], [null, '('], ['str', php($typed)], [null, ','], [null, ' '], ['lit', 'null'], [null, ')'], [null, ';']],
            code_tokens('$phoneUtil->parse(' . php($typed) . ', null);'),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function sources(): iterable
    {
        yield 'nothing' => [''];
        yield 'a call' => ["\$phoneUtil->format(\$number, PhoneNumberFormat::E164);"];
        yield 'several lines' => ["\$a = 1;\n\n    \$b = [2, 3];\n"];
        yield 'text typed in' => ['$phoneUtil->parse(' . php("<b>&amp;</b> 'quoted' \"too\"\n\ttabbed ☎ Zoë {{ \$x }} @if") . ');'];
        yield 'a string left open' => ["\$phoneUtil->parse('0117 496"];
        yield 'a closing tag' => ['$a = 1; ?> <b>not PHP</b> <?php $b = 2;'];
        yield 'a comment that ends PHP' => ["// done ?>\n<i>after</i>"];
        yield 'an interpolated string' => ['$a = "Call {$number} or $other now";'];
        yield 'a heredoc' => ["\$a = <<<TEXT\n  Call \$number\n  TEXT;\n"];
        yield 'not PHP at all' => ['<html lang="en"> & more'];
        yield 'the end of the script' => ['$a = 1; __halt_compiler(); anything <at> all'];
    }

    #[DataProvider('sources')]
    public function testThePiecesPutTogetherAreTheCodeAgain(string $source): void
    {
        self::assertSame($source, implode('', array_column(code_tokens($source), 1)));
    }
}
