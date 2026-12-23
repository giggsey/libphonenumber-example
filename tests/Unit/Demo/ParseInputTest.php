<?php

declare(strict_types=1);

namespace Tests\Unit\Demo;

use App\Demo\ParseInput;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

final class ParseInputTest extends TestCase
{
    public function testInputIsReadFromTheParametersTheDemoHasAlwaysUsed(): void
    {
        $input = ParseInput::fromRequest(new Request([
            'phonenumber' => ' 0117 496 0123 ',
            'country' => 'gb',
            'language' => 'pt_BR',
            'region' => 'br',
        ]));

        self::assertSame('0117 496 0123', $input->number);
        self::assertSame('GB', $input->defaultRegion);
        self::assertSame('pt_BR', $input->language);
        self::assertSame('BR', $input->userRegion);
    }

    public function testMissingParametersGetTheirDefaults(): void
    {
        $input = ParseInput::fromRequest(new Request());

        self::assertSame('', $input->number);
        self::assertNull($input->defaultRegion);
        self::assertSame('en', $input->language);
        self::assertNull($input->userRegion);
    }

    public function testOnlyTwoLettersMakeARegion(): void
    {
        self::assertSame('GB', ParseInput::region('GB'));
        self::assertSame('GB', ParseInput::region('gb'));
        self::assertSame('XX', ParseInput::region('xx'));

        foreach (['', 'G', 'GBR', '44', '001', 'G B', 'G1', 'ÉÉ', '<b>', "GB\n"] as $value) {
            self::assertNull(ParseInput::region($value), var_export($value, true));
        }
    }

    public function testOnlyALanguageTagMakesALanguage(): void
    {
        foreach (['en', 'de', 'fil', 'pt_BR', 'pt-BR', 'zh-Hant', 'zh_Hant_HK', 'es-419'] as $value) {
            self::assertSame($value, ParseInput::language($value));
        }

        foreach (['', 'e', 'english', '../en', 'en/', 'en.php', 'en us', '<i>', "en\n", 'en-', 'en--US', 'a-b-c-d-e'] as $value) {
            self::assertSame('en', ParseInput::language($value), var_export($value, true));
        }
    }

    public function testTheQueryStringLeadsBackToTheSameInput(): void
    {
        $input = new ParseInput('0117 496 0123', 'GB', 'de', 'DE');

        self::assertSame(
            ['phonenumber' => '0117 496 0123', 'country' => 'GB', 'language' => 'de', 'region' => 'DE'],
            $input->query(),
        );
        self::assertEquals($input, ParseInput::fromRequest(new Request($input->query())));

        self::assertSame(
            ['phonenumber' => '+441174960123', 'country' => '', 'language' => '', 'region' => ''],
            (new ParseInput('+441174960123'))->query(),
        );
    }
}
