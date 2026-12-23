<?php

declare(strict_types=1);

namespace Tests\Unit\Demo;

use App\Demo\FindDemo;
use App\Demo\FindInput;
use App\Demo\FindResult;
use App\Demo\FoundNumber;
use Illuminate\Http\Request;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use PHPUnit\Framework\TestCase;

final class FindDemoTest extends TestCase
{
    private static function demo(string $text, ?string $region = null, string $leniency = FindInput::DEFAULT_LENIENCY): FindResult
    {
        return (new FindDemo(PhoneNumberUtil::getInstance()))->run(new FindInput($text, $region, $leniency));
    }

    /**
     * @return list<string>
     */
    private static function found(FindResult $result): array
    {
        return array_map(static fn(FoundNumber $match): string => $match->rawString, $result->matches);
    }

    public function testNumbersAreFoundAndOtherDigitsLeftAlone(): void
    {
        $result = self::demo('Ring 0117 496 0123 before 17:30 on 2026-01-15, or +1 212-555-0123 ext. 42. Order 1234567.', 'GB');

        self::assertSame(['0117 496 0123', '+1 212-555-0123 ext. 42'], self::found($result));
        self::assertFalse($result->truncated);

        $first = $result->matches[0];
        self::assertSame(5, $first->start);
        self::assertSame(18, $first->end);
        self::assertSame('+441174960123', $first->e164);
        self::assertSame('+44 117 496 0123', $first->international);
        self::assertSame(PhoneNumberType::FIXED_LINE, $first->type);
        self::assertSame('GB', $first->regionCode);

        self::assertSame('US', $result->matches[1]->regionCode);
    }

    public function testWithoutARegionOnlyInternationalNumbersAreFound(): void
    {
        self::assertSame(['+1 212-555-0123'], self::found(self::demo('Ring 0117 496 0123 or +1 212-555-0123.')));
    }

    public function testLeniencyDecidesWhatCounts(): void
    {
        $text = 'Is it 0117 4960123, 01174960123, 0117 496 0123, 011 7496 0123, 0117-496-0123 or 0 1 1 7 4 9 6 0 1 2 3?';

        $valid = self::found(self::demo($text, 'GB', 'VALID'));
        $strict = self::found(self::demo($text, 'GB', 'STRICT_GROUPING'));
        $exact = self::found(self::demo($text, 'GB', 'EXACT_GROUPING'));

        self::assertCount(6, $valid);
        self::assertSame(['0117 4960123', '01174960123', '0117 496 0123', '0117-496-0123'], $strict);
        self::assertSame(['01174960123', '0117 496 0123', '0117-496-0123'], $exact);

        // Lenient enough to take a date and an order number for phone numbers
        self::assertSame(
            ['2026-01-15', '1234567'],
            self::found(self::demo('Delivered 2026-01-15, order 1234567.', 'GB', 'POSSIBLE')),
        );
        self::assertSame([], self::found(self::demo('Delivered 2026-01-15, order 1234567.', 'GB', 'VALID')));
    }

    public function testTheTextIsCutUpAroundTheMatchesWithNothingLost(): void
    {
        // Positions are counted in characters, which matters as soon as the text is not plain ASCII
        $text = 'Zoë’s café ☎ 0117 496 0123 — or +44 7400 123456 ✓';
        $result = self::demo($text, 'GB');

        $fragments = $result->fragments();

        self::assertSame($text, implode('', array_column($fragments, 'text')));
        self::assertSame(
            [null, 0, null, 1, null],
            array_column($fragments, 'match'),
        );
        self::assertSame('0117 496 0123', $fragments[1]['text']);
        self::assertSame('+44 7400 123456', $fragments[3]['text']);
        self::assertSame(' ✓', $fragments[4]['text']);
    }

    public function testATextWithoutNumbersComesBackWhole(): void
    {
        $result = self::demo('Nothing to see here.', 'GB');

        self::assertSame([], $result->matches);
        self::assertSame([['text' => 'Nothing to see here.', 'match' => null]], $result->fragments());
    }

    public function testTheSearchStopsAtTheLimit(): void
    {
        $result = self::demo(str_repeat('+44 117 496 0123, ', FindDemo::MAX_MATCHES + 5));

        self::assertCount(FindDemo::MAX_MATCHES, $result->matches);
        self::assertTrue($result->truncated);
    }

    public function testTheCodeShownIsTheCodeThatRan(): void
    {
        self::assertSame(
            "\$matches = \$phoneUtil->findNumbers('Call 0117 496 0123', 'GB', Leniency::STRICT_GROUPING());",
            self::demo('Call 0117 496 0123', 'GB', 'STRICT_GROUPING')->code,
        );
        self::assertStringEndsWith(", null, Leniency::VALID());", self::demo('Call me')->code);
    }

    public function testInputIsTakenFromTheQueryString(): void
    {
        $input = FindInput::fromRequest(new Request([
            'text' => "  first line\r\nsecond\tline\x00  ",
            'country' => 'gb',
            'leniency' => 'exact_grouping',
        ]));

        self::assertSame("first line\nsecond\tline", $input->text);
        self::assertSame('GB', $input->defaultRegion);
        self::assertSame('EXACT_GROUPING', $input->leniency);

        $defaults = FindInput::fromRequest(new Request(['leniency' => 'ANYTHING_GOES', 'country' => 'Britain']));

        self::assertSame('', $defaults->text);
        self::assertNull($defaults->defaultRegion);
        self::assertSame('VALID', $defaults->leniency);
    }

    public function testLengthIsCountedInCharactersNotBytes(): void
    {
        self::assertFalse((new FindInput(str_repeat('é', FindInput::MAX_LENGTH)))->isTooLong());
        self::assertTrue((new FindInput(str_repeat('é', FindInput::MAX_LENGTH + 1)))->isTooLong());
    }
}
