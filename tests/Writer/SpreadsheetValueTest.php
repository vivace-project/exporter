<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Tests\Writer;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vivace\Exporter\Exception\InvalidDataFormatException;
use Vivace\Exporter\Tests\Source\Fixtures\ObjectWithToString;
use Vivace\Exporter\Writer\SpreadsheetValue;

final class SpreadsheetValueTest extends TestCase
{
    #[DataProvider('provideValueKeepsItsTypeCases')]
    public function testValueKeepsItsType(mixed $value, bool|int|float|string|null $expected): void
    {
        static::assertSame($expected, SpreadsheetValue::normalize($value));
    }

    /**
     * @return iterable<string, array{mixed, bool|int|float|string|null}>
     */
    public static function provideValueKeepsItsTypeCases(): iterable
    {
        yield 'null' => [null, null];
        yield 'empty string' => ['', null];
        yield 'true' => [true, true];
        yield 'false' => [false, false];
        yield 'integer' => [42, 42];
        yield 'float' => [1234.5, 1234.5];
        yield 'not a number' => [\NAN, 'NAN'];
        yield 'infinity' => [\INF, 'INF'];
        yield 'negative infinity' => [-\INF, '-INF'];
        yield 'text' => ['Huber Bakery', 'Huber Bakery'];
        yield 'number in a text' => ['249.00', '249.00'];
        yield 'formula' => ['=1+2', '=1+2'];
        yield 'stringable' => [new ObjectWithToString('Huber Bakery'), 'Huber Bakery'];
        yield 'date in another format' => ['2026-12-06 14:30:00', '2026-12-06 14:30:00'];
        yield 'invalid date of the right length' => ['Sun, 06 Dec 2026 14:30:00 +01xx', 'Sun, 06 Dec 2026 14:30:00 +01xx'];
    }

    public function testDateTimeIsADate(): void
    {
        $date = new \DateTime('2026-12-06 14:30:00', new \DateTimeZone('Europe/Zurich'));

        static::assertSame($date, SpreadsheetValue::normalize($date));
    }

    public function testRfc1123TextIsADate(): void
    {
        $date = SpreadsheetValue::normalize('Sun, 06 Dec 2026 14:30:00 +0100');

        static::assertInstanceOf(\DateTimeInterface::class, $date);
        static::assertSame('2026-12-06 14:30:00 +01:00', $date->format('Y-m-d H:i:s P'));
    }

    #[DataProvider('provideValueIsRejectedCases')]
    public function testValueIsRejected(mixed $value, string $type): void
    {
        $this->expectException(InvalidDataFormatException::class);
        $this->expectExceptionMessage(\sprintf('A value of a spreadsheet must be a scalar, a date, a Stringable or null, %s given.', $type));

        SpreadsheetValue::normalize($value);
    }

    /**
     * @return iterable<array{mixed, string}>
     */
    public static function provideValueIsRejectedCases(): iterable
    {
        yield [['a', 'b'], 'array'];
        yield [new \stdClass(), 'stdClass'];
    }

    public function testLongTextIsCutToTheCharactersOfACell(): void
    {
        static::assertSame(str_repeat('a', 32767), SpreadsheetValue::text(str_repeat('a', 32768)));
        static::assertSame(str_repeat('€', 32767), SpreadsheetValue::text(str_repeat('€', 32768)));
        // 20000 characters of 3 bytes are longer than the limit in bytes, but not in characters
        static::assertSame(str_repeat('€', 20000), SpreadsheetValue::text(str_repeat('€', 20000)));
    }

    public function testLongTextThatIsNotUtf8IsCutToItsBytes(): void
    {
        static::assertSame(str_repeat("\xff", 32767), SpreadsheetValue::text(str_repeat("\xff", 40000)));
    }
}
