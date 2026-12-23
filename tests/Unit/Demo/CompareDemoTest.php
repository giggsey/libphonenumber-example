<?php

declare(strict_types=1);

namespace Tests\Unit\Demo;

use App\Demo\CompareDemo;
use App\Demo\CompareInput;
use App\Demo\CompareResult;
use libphonenumber\MatchType;
use libphonenumber\PhoneNumberUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CompareDemoTest extends TestCase
{
    private static function demo(string $first, string $second): CompareResult
    {
        return (new CompareDemo(PhoneNumberUtil::getInstance()))->run(new CompareInput($first, $second));
    }

    /**
     * @return iterable<string, array{string, string, MatchType}>
     */
    public static function pairs(): iterable
    {
        yield 'punctuated differently' => ['+1 650 253 0000', '+1 (650) 253-0000', MatchType::EXACT_MATCH];
        yield 'international against national' => ['+44 117 496 0123', '0117 496 0123', MatchType::NSN_MATCH];
        yield 'a full number against a local one' => ['+44 117 496 0123', '496 0123', MatchType::SHORT_NSN_MATCH];
        yield 'with and without an extension' => ['+44 117 496 0123 ext. 5', '+44 117 496 0123', MatchType::SHORT_NSN_MATCH];
        yield 'one digit apart' => ['+44 117 496 0123', '+44 117 496 0124', MatchType::NO_MATCH];
        yield 'not a number' => ['+44 117 496 0123', 'reception', MatchType::NOT_A_NUMBER];
        yield 'markup' => ['<b>', '"\'', MatchType::NOT_A_NUMBER];
    }

    #[DataProvider('pairs')]
    public function testTwoNumbersAreCompared(string $first, string $second, MatchType $expected): void
    {
        self::assertSame($expected, self::demo($first, $second)->match);
    }

    public function testTheCodeShownIsTheCodeThatRan(): void
    {
        self::assertSame(
            "\$phoneUtil->isNumberMatch('+44 117 496 0123', 'it\\'s');",
            self::demo('+44 117 496 0123', "it's")->code,
        );
    }

    public function testEveryAnswerIsListedBestFirstAndExplained(): void
    {
        $answers = CompareResult::answers();

        self::assertCount(count(MatchType::cases()), $answers);
        self::assertSame(MatchType::EXACT_MATCH, $answers[0]);
        self::assertSame(MatchType::NOT_A_NUMBER, $answers[count($answers) - 1]);

        foreach ($answers as $answer) {
            self::assertNotSame('', CompareResult::meaning($answer), $answer->name . ' has no explanation');
        }
    }
}
