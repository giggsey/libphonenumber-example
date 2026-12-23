<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use App\Report\NumberLink;
use InvalidArgumentException;
use libphonenumber\PhoneNumberType;
use PHPUnit\Framework\TestCase;
use stdClass;

use function App\View\php;
use function App\View\short_name;
use function App\View\value_kind;

final class FunctionsTest extends TestCase
{
    public function testValuesAreWrittenAsPhpSource(): void
    {
        self::assertSame("'GB'", php('GB'));
        self::assertSame("'it\\'s'", php("it's"));
        self::assertSame("'a\\\\b'", php('a\\b'));
        self::assertSame('null', php(null));
        self::assertSame('true', php(true));
        self::assertSame('false', php(false));
        self::assertSame('44', php(44));
    }

    public function testNamespacesAreDropped(): void
    {
        self::assertSame('PhoneNumberType', short_name(PhoneNumberType::class));
        self::assertSame('stdClass', short_name(stdClass::class));
    }

    public function testEachKindOfValueIsToldApart(): void
    {
        self::assertSame('null', value_kind(null));
        self::assertSame('bool', value_kind(true));
        self::assertSame('bool', value_kind(false));
        self::assertSame('int', value_kind(0));
        self::assertSame('str', value_kind(''));
        self::assertSame('str', value_kind('0'));
        self::assertSame('enum', value_kind(PhoneNumberType::MOBILE));
        self::assertSame('number', value_kind(new NumberLink('100', '100', 'GB')));
        self::assertSame('list', value_kind([]));
        self::assertSame('list', value_kind(['GB', 'JE']));
    }

    public function testAValueThatCannotBeShownIsAProgrammingError(): void
    {
        $this->expectException(InvalidArgumentException::class);

        value_kind(new stdClass());
    }
}
