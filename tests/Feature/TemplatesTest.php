<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Library;
use App\Report\NumberLink;
use FilesystemIterator;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use InvalidArgumentException;
use libphonenumber\PhoneNumberType;
use PhpToken;
use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use stdClass;
use Tests\TestCase;

use function App\View\php;

/**
 * The templates.
 *
 * Blade escapes what a template prints with {{ }}, and only that. The first tests here read the
 * templates and refuse every other way of printing, so that "everything is escaped" stays true
 * of them whoever edits them next. The rest are about the two templates that turn plain values
 * into markup: what the library returned, and the code that asked for it.
 */
final class TemplatesTest extends TestCase
{
    private const DIRECTORY = __DIR__ . '/../../resources/views';

    /**
     * The Blade tags the templates use. None of them prints anything that is not escaped.
     */
    private const TAGS = [
        'extends', 'section', 'endsection', 'yield', 'include', 'use', 'php', 'endphp', 'class', 'selected',
        'if', 'elseif', 'else', 'endif', 'foreach', 'endforeach', 'switch', 'case', 'break', 'endswitch',
    ];

    private const PRINTING_FUNCTIONS = ['printf', 'vprintf', 'print_r', 'var_dump', 'var_export'];

    public function testNoTemplatePrintsWithoutEscaping(): void
    {
        foreach (self::sources() as $name => $source) {
            self::assertStringNotContainsString('{!!', $source, $name . ' prints something raw. Use {{ }}.');
            self::assertDoesNotMatchRegularExpression('~<\?~', $source, $name . ' has a PHP tag in it. Use {{ }} and @php.');
        }
    }

    public function testTheTemplatesOnlyUseTagsThatEscape(): void
    {
        $unknown = [];

        foreach (self::sources() as $name => $source) {
            preg_match_all('~\B@(\w+)~', self::withoutCode($source), $matches);

            foreach (array_diff($matches[1], self::TAGS) as $tag) {
                $unknown[] = $name . ': @' . $tag;
            }
        }

        self::assertSame([], $unknown, 'If the tag prints nothing unescaped, add it to the list at the top of this test.');
    }

    public function testNoPhpBlockPrints(): void
    {
        $found = [];

        foreach (self::sources() as $name => $source) {
            preg_match_all('~@php\b(.*?)@endphp~s', $source, $blocks);

            foreach ($blocks[1] as $block) {
                $tokens = array_values(array_filter(
                    PhpToken::tokenize('<?php ' . $block),
                    static fn(PhpToken $token): bool => !$token->isIgnorable(),
                ));

                foreach ($tokens as $index => $token) {
                    $calls = ($tokens[$index + 1] ?? null)?->text === '(';

                    if (
                        $token->is([T_ECHO, T_PRINT, T_CLOSE_TAG, T_INLINE_HTML])
                        || ($calls && $token->is(T_STRING) && in_array(strtolower($token->text), self::PRINTING_FUNCTIONS, true))
                    ) {
                        $found[] = $name . ': ' . trim($token->text);
                    }
                }
            }
        }

        self::assertSame([], $found, 'A @php block is for working something out. Print it with {{ }}.');
    }

    public function testInsideATagValuesAreOnlyPrintedBetweenQuotes(): void
    {
        $found = [];

        foreach (self::sources() as $name => $source) {
            foreach (self::printedOutsideQuotes($source) as $tag) {
                $found[] = $name . ': ' . $tag;
            }
        }

        self::assertSame([], $found, 'Escaping keeps a value inside the quotes of an attribute, and nowhere else in a tag.');
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function tags(): iterable
    {
        yield 'text' => ['<p>{{ $name }}</p>', 0];
        yield 'a quoted attribute' => ['<p title="{{ $name }}">x</p>', 0];
        yield 'a single-quoted attribute' => ["<p title='{{ \$name }}'>x</p>", 0];
        yield 'part of an attribute' => ['<p class="verdict verdict-{{ $tone }}" id="x">x</p>', 0];
        yield 'an attribute that is not always there' => ['<a href="{{ $url }}"@if ($count > 1) rel="{{ $rel }}"@endif>{{ $text }}</a>', 0];
        yield 'a call with brackets and arrows in it' => ['<a href="{{ url([\'a\' => $b->c(")")]) }}">x</a>', 0];
        yield 'an attribute without quotes' => ['<p title={{ $name }}>x</p>', 1];
        yield 'a whole attribute' => ['<p {{ $attributes }}>x</p>', 1];
        yield 'the name of a tag' => ['<h{{ $level }}>x</h{{ $level }}>', 2];
        yield 'after the quotes have closed' => ['<p title="a" {{ $more }} id="b">x</p>', 1];
    }

    #[DataProvider('tags')]
    public function testValuesPrintedOutsideQuotesAreFound(string $source, int $expected): void
    {
        self::assertCount($expected, self::printedOutsideQuotes($source));
    }

    public function testNothingOutsideTheTemplatesHandsThemReadyMadeHtml(): void
    {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(self::DIRECTORY, 2) . '/app', FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            self::assertInstanceOf(SplFileInfo::class, $file);

            // What Blade prints as it is, trusting that it has been escaped already
            self::assertDoesNotMatchRegularExpression(
                '~Htmlable|HtmlString|DeferringDisplayableValue~',
                (string) file_get_contents($file->getPathname()),
                $file->getPathname(),
            );
        }
    }

    public function testEveryTemplateIsLookedAt(): void
    {
        self::assertSame(
            [
                'compare.blade.php', 'errors/404.blade.php', 'errors/429.blade.php', 'errors/500.blade.php', 'find.blade.php',
                'layout.blade.php', 'parse.blade.php', 'partials/calls.blade.php', 'partials/code.blade.php',
                'partials/dialling.blade.php', 'partials/value.blade.php', 'region.blade.php', 'type.blade.php',
            ],
            array_keys(self::sources()),
        );
    }

    public function testEachKindOfValueIsMarkedUp(): void
    {
        self::assertSame('<span class="val val-null">null</span>', self::value(null));
        self::assertSame('<span class="val val-true">true</span>', self::value(true));
        self::assertSame('<span class="val val-false">false</span>', self::value(false));
        self::assertSame('<span class="val val-int">44</span>', self::value(44));
        self::assertSame('<span class="val val-str">Bristol</span>', self::value('Bristol'));
        self::assertSame('<span class="val val-str"></span>', self::value(''));
        self::assertSame('<span class="val val-str"> padded </span>', self::value(' padded '));
        self::assertSame(
            '<span class="val val-enum"><span class="val-type">PhoneNumberType::</span><wbr>MOBILE</span>',
            self::value(PhoneNumberType::MOBILE),
        );
        self::assertSame(
            '<a class="val val-number" href="/?phonenumber=100&amp;country=GB&amp;v=' . Library::version() . '">100</a>',
            self::value(new NumberLink('100', '100', 'GB')),
        );
        self::assertSame(
            '<span class="val val-list"><span class="val-punct">[</span><span class="val val-str">GB</span>'
                . '<span class="val-punct">, </span><span class="val val-str">JE</span>'
                . '<span class="val-punct">, </span><span class="val val-int">3</span><span class="val-punct">]</span></span>',
            self::value(['GB', 'JE', 3]),
        );
        self::assertSame(
            '<span class="val val-list"><span class="val-punct">[</span><span class="val-punct">]</span></span>',
            self::value([]),
        );
    }

    public function testTextInsideValuesIsEscaped(): void
    {
        self::assertSame('<span class="val val-str">&lt;b&gt;&quot;&#039;&amp;</span>', self::value('<b>"\'&'));
        self::assertStringNotContainsString('<script>', self::value(['<script>']));
        self::assertStringNotContainsString('"><script>', self::value(new NumberLink('"><script>', '"><script>')));
    }

    public function testAValueThatCannotBeShownIsAProgrammingError(): void
    {
        try {
            self::value(new stdClass());
            self::fail('Something was printed for a value there is no way of showing.');
        } catch (ViewException $exception) {
            self::assertInstanceOf(InvalidArgumentException::class, $exception->getPrevious());
        }
    }

    public function testCodeIsMarkedPieceByPiece(): void
    {
        self::assertSame(
            '<span class="tok-var">$number</span> = <span class="tok-var">$phoneUtil</span>-&gt;<span class="tok-call">parse</span>'
                . '(<span class="tok-str">&#039;0117 496 0123&#039;</span>, <span class="tok-str">&#039;GB&#039;</span>);',
            self::renderCode("\$number = \$phoneUtil->parse('0117 496 0123', 'GB');"),
        );
    }

    public function testTextTypedIntoTheDemoStaysTextInsideCode(): void
    {
        $html = self::renderCode('$phoneUtil->parse(' . php('</code></pre><script>alert(1)</script>{{ 7 * 7 }}') . ');');

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('</code>', $html);
        self::assertStringNotContainsString('49', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;{{ 7 * 7 }}', $html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function code(): iterable
    {
        yield 'nothing' => [''];
        yield 'a call' => ["\$phoneUtil->format(\$number, PhoneNumberFormat::E164);"];
        yield 'several lines' => ["\$a = 1;\n\n    \$b = [2, 3];\n"];
        yield 'text typed in' => ['$phoneUtil->parse(' . php("<b>&amp;</b> 'quoted' \"too\"\n\ttabbed ☎ Zoë {{ \$x }} @if") . ');'];
        yield 'a string left open' => ["\$phoneUtil->parse('0117 496"];
        yield 'a closing tag' => ['$a = 1; ?> <b>not PHP</b> <?php $b = 2;'];
        yield 'not PHP at all' => ['<html lang="en"> & more'];
    }

    #[DataProvider('code')]
    public function testCodeIsPrintedAsItIsWritten(string $source): void
    {
        $html = self::renderCode($source);

        self::assertSame($source, html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));

        // Take away the spans that mark the pieces and the escaped characters, and no markup is left
        $rest = (string) preg_replace('~<span class="tok-[a-z]+">|</span>|&(?:lt|gt|amp|quot|#039);~', '', $html);
        self::assertDoesNotMatchRegularExpression('~[<>&]~', $rest);
    }

    public function testATemplateThatReadsWhatItWasNeverGivenFails(): void
    {
        // Laravel turns the warning into an error, so nothing is printed in the variable's place
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Undefined variable $nobodySaidWho');

        Blade::render('<p>Hello {{ $nobodySaidWho }}</p>');
    }

    /**
     * What the template for values prints for one value.
     */
    private static function value(mixed $value): string
    {
        return view('partials.value', ['value' => $value])->render();
    }

    /**
     * What the template for code prints for a piece of code.
     */
    private static function renderCode(string $source): string
    {
        return view('partials.code', ['source' => $source])->render();
    }

    /**
     * Where in a template a value is printed inside a tag but not inside the quotes of an
     * attribute. Each is given as the tag it is in.
     *
     * @return list<string>
     */
    private static function printedOutsideQuotes(string $source): array
    {
        $source = (string) preg_replace('~\{\{.*?\}\}~s', "\x01", self::withoutCode($source));

        $found = [];
        $tag = null;
        $quote = null;

        for ($i = 0, $length = strlen($source); $i < $length; $i++) {
            $character = $source[$i];

            if ($tag === null) {
                if ($character === '<' && preg_match('~[a-zA-Z/]~A', $source, $match, 0, $i + 1) === 1) {
                    $tag = '';
                }
            } elseif ($quote !== null) {
                $quote = $character === $quote ? null : $quote;
            } elseif ($character === '"' || $character === "'") {
                $quote = $character;
            } elseif ($character === '>') {
                $tag = null;

                continue;
            } elseif ($character === "\x01") {
                $found[] = strtr($tag, ["\x01" => '{{ … }}', "\n" => ' ']) . '{{ … }}';
            }

            if ($tag !== null) {
                $tag .= $character;
            }
        }

        return $found;
    }

    /**
     * A template with everything taken out that is PHP rather than HTML: comments, @php blocks
     * and what a Blade tag is given in brackets. "@if ($a > 1)" becomes "@if".
     */
    private static function withoutCode(string $source): string
    {
        $source = (string) preg_replace(['~\{\{--.*?--\}\}~s', '~(@php)\b.*?(@endphp)~s'], ['', '$1 $2'], $source);

        $result = '';

        for ($i = 0, $length = strlen($source); $i < $length;) {
            if (preg_match('~\B@\w+[ \t]*\(~A', $source, $match, 0, $i) !== 1) {
                $result .= $source[$i++];

                continue;
            }

            $result .= rtrim(substr($match[0], 0, -1)) . ' ';
            $i += strlen($match[0]);

            // To the bracket that closes the one just opened, whatever is in between
            for ($depth = 1, $quote = null; $i < $length && $depth > 0; $i++) {
                $character = $source[$i];

                if ($quote !== null) {
                    if ($character === '\\') {
                        $i++;
                    } elseif ($character === $quote) {
                        $quote = null;
                    }
                } elseif ($character === '"' || $character === "'") {
                    $quote = $character;
                } else {
                    $depth += match ($character) {
                        '(' => 1,
                        ')' => -1,
                        default => 0,
                    };
                }
            }
        }

        return $result;
    }

    /**
     * Every template, by its path inside resources/views.
     *
     * @return array<string, string>
     */
    private static function sources(): array
    {
        $directory = (string) realpath(self::DIRECTORY);
        $sources = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
            self::assertInstanceOf(SplFileInfo::class, $file);

            $sources[substr($file->getPathname(), strlen($directory) + 1)] = (string) file_get_contents($file->getPathname());
        }

        ksort($sources);

        return $sources;
    }
}
