<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Text;
use PHPUnit\Framework\TestCase;

final class TextTest extends TestCase
{
    public function testWhatWasTypedIsTrimmed(): void
    {
        self::assertSame('padded', Text::line("  padded\t"));
        self::assertSame("two\nlines", Text::block("\n two\nlines \n"));
        self::assertSame('', Text::line("  \t "));
        self::assertSame('', Text::block(''));
    }

    public function testAnythingButTextIsTreatedAsMissing(): void
    {
        foreach ([['a', 'b'], ['x' => ['y' => 'z']], 5, 1.5, true, null] as $value) {
            self::assertSame('', Text::line($value));
            self::assertSame('', Text::block($value));
        }
    }

    public function testBrokenBytesAreReplacedSoThatEverythingDownstreamIsValidUtf8(): void
    {
        $text = Text::line("caf\xe9 \xff\xfe ok");

        self::assertTrue(mb_check_encoding($text, 'UTF-8'));
        self::assertStringEndsWith(' ok', $text);
        self::assertTrue(mb_check_encoding(Text::block("\xf0\x9f"), 'UTF-8'));
    }

    public function testControlCharactersAreTakenOutOfALine(): void
    {
        self::assertSame('one two three tab [31m', Text::line("one\r\ntwo\x00three\ttab\x1b[31m\x7f"));
    }

    public function testABlockKeepsItsLineBreaksAndTabsButNoOtherControlCharacters(): void
    {
        self::assertSame("one\ntwo\nthree\n\tfour!", Text::block("one\r\ntwo\rthree\n\tfour\x00\x08\x1b!"));
    }

    public function testOverlongValuesAreCutWithoutLeavingHalfACharacter(): void
    {
        self::assertSame(4096, strlen(Text::line(str_repeat('a', 10000))));

        $wide = Text::line(str_repeat('€', 3000));

        self::assertLessThanOrEqual(4096 + 3, strlen($wide));
        self::assertTrue(mb_check_encoding($wide, 'UTF-8'));
        self::assertStringStartsWith('€€€', $wide);
    }
}
