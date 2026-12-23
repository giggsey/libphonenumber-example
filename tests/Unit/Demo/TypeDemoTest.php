<?php

declare(strict_types=1);

namespace Tests\Unit\Demo;

use App\Demo\TypeDemo;
use App\Demo\TypeInput;
use App\Report\Row;
use Illuminate\Http\Request;
use libphonenumber\PhoneNumberUtil;
use PHPUnit\Framework\TestCase;

final class TypeDemoTest extends TestCase
{
    /**
     * @return list<mixed> What the field shows after each key
     */
    private static function shown(string $number, ?string $region): array
    {
        $result = (new TypeDemo(PhoneNumberUtil::getInstance()))->run(new TypeInput($number, $region));

        return array_map(static fn(Row $row): mixed => $row->value, $result->keys->rows());
    }

    public function testEveryKeyIsHandedToTheFormatterInTurn(): void
    {
        $result = (new TypeDemo(PhoneNumberUtil::getInstance()))->run(new TypeInput('6502530000', 'US'));

        self::assertSame('(650) 253-0000', $result->formatted);
        self::assertSame(
            ['6', '65', '650', '650-2', '650-25', '650-253', '650-2530', '(650) 253-00', '(650) 253-000', '(650) 253-0000'],
            self::shown('6502530000', 'US'),
        );
        self::assertSame(
            ["'6'", "'5'", "'0'", "'2'", "'5'", "'3'", "'0'", "'0'", "'0'", "'0'"],
            array_map(static fn(Row $row): string => $row->arguments, $result->keys->rows()),
        );
        self::assertSame('$formatter->inputDigit(\'6\')', $result->keys->rows()[0]->call());
    }

    public function testTheCodeShownDoesWhatWasDone(): void
    {
        $result = (new TypeDemo(PhoneNumberUtil::getInstance()))->run(new TypeInput("0117 it's", 'GB'));

        self::assertSame(
            "\$formatter = \$phoneUtil->getAsYouTypeFormatter('GB');\n\n"
                . "foreach (mb_str_split('0117 it\\'s') as \$key) {\n"
                . "    \$formatted = \$formatter->inputDigit(\$key);\n"
                . '}',
            $result->code,
        );

        // Run as it is written, it comes to the same
        $phoneUtil = PhoneNumberUtil::getInstance();
        $formatted = null;
        eval($result->code);

        self::assertSame($result->formatted, $formatted);
    }

    public function testWithoutARegionANumberCanStillStartWithItsCountry(): void
    {
        self::assertSame('+44 117 496 0123', self::shown('+441174960123', null)[12]);
        self::assertSame('01174960123', self::shown('01174960123', null)[10]);
    }

    public function testWhatIsNotADigitIsShownAsItWasTyped(): void
    {
        self::assertSame('1800FLOWERS', self::shown('1800FLOWERS', 'US')[10]);
        self::assertSame(['☎', '☎é'], self::shown('☎é', 'GB'));
    }

    public function testNothingTypedIsNothingShown(): void
    {
        $result = (new TypeDemo(PhoneNumberUtil::getInstance()))->run(new TypeInput('', 'GB'));

        self::assertSame('', $result->formatted);
        self::assertSame([], $result->keys->rows());
    }

    public function testWhatIsTypedIsReadFromTheParametersTheParsePageUses(): void
    {
        $input = TypeInput::fromRequest(new Request(['phonenumber' => "  0117\t496 ", 'country' => 'gb']));

        self::assertSame('0117 496', $input->number);
        self::assertSame('GB', $input->region);

        $long = TypeInput::fromRequest(new Request(['phonenumber' => str_repeat('٤', 60), 'country' => 'nowhere']));

        self::assertSame(TypeInput::MAX_LENGTH, mb_strlen($long->number));
        self::assertNull($long->region);
    }
}
