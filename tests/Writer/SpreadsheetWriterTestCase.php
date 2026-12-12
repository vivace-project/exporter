<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Tests\Writer;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;
use Vivace\Exporter\Exception\InvalidDataFormatException;
use Vivace\Exporter\Tests\Source\Fixtures\ObjectWithToString;
use Vivace\Exporter\Writer\TypedWriterInterface;

/**
 * What every XLSX and ODS writer does alike, whatever library it uses: the files are read back with
 * PhpSpreadsheet and as XML.
 */
abstract class SpreadsheetWriterTestCase extends TestCase
{
    protected string $filename;

    private string|false $precision = false;

    protected function setUp(): void
    {
        $this->filename = sys_get_temp_dir().'/vivace_exporter_spreadsheet_'.bin2hex(random_bytes(4)).'.'.$this->format();

        // PHP and the libraries write floats with the precision setting, which phpunit.xml.dist lowers to
        // 8 digits: too few for the seconds of a date. 14 is the default of PHP.
        $this->precision = ini_set('precision', '14');
    }

    protected function tearDown(): void
    {
        if (false !== $this->precision) {
            ini_set('precision', $this->precision);
        }

        if (is_file($this->filename)) {
            unlink($this->filename);
        }
    }

    public function testFormatAndMimeType(): void
    {
        $writer = $this->createWriter($this->filename);

        static::assertSame($this->format(), $writer->getFormat());
        static::assertSame(
            'xlsx' === $this->format() ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'application/vnd.oasis.opendocument.spreadsheet',
            $writer->getDefaultMimeType()
        );
    }

    public function testHeadersFiltersAndSheetName(): void
    {
        $this->export($this->createWriter($this->filename), [
            ['number' => 'C-1001', 'name' => 'Huber Bakery', 'city' => 'Bern'],
            ['number' => 'C-1002', 'name' => 'Meier Cycles', 'city' => 'Thun'],
        ]);

        $sheet = $this->load();
        static::assertSame('Worksheet', $sheet->getTitle());
        static::assertSame([
            ['number', 'name', 'city'],
            ['C-1001', 'Huber Bakery', 'Bern'],
            ['C-1002', 'Meier Cycles', 'Thun'],
        ], $sheet->toArray(null, false, false));
        static::assertSame('A1:C3', $sheet->getAutoFilter()->getRange());
    }

    public function testWithoutHeaders(): void
    {
        $this->export($this->createWriter($this->filename, false), [
            ['number' => 'C-1001', 'name' => 'Huber Bakery'],
            ['number' => 'C-1002', 'name' => 'Meier Cycles'],
        ]);

        $sheet = $this->load();
        static::assertSame([['C-1001', 'Huber Bakery'], ['C-1002', 'Meier Cycles']], $sheet->toArray(null, false, false));
        static::assertSame('', $sheet->getAutoFilter()->getRange());
    }

    public function testWithoutFilters(): void
    {
        $this->export($this->createWriter($this->filename, true, false), [['number' => 'C-1001']]);

        $sheet = $this->load();
        static::assertSame([['number'], ['C-1001']], $sheet->toArray(null, false, false));
        static::assertSame('', $sheet->getAutoFilter()->getRange());
    }

    public function testTypes(): void
    {
        $this->export($this->createWriter($this->filename), [[
            'int' => 42,
            'float' => 1234.5,
            'true' => true,
            'false' => false,
            'null' => null,
            'empty' => '',
            'decimal' => '249.00',
            'stringable' => new ObjectWithToString('Huber Bakery'),
            'last' => 'end',
        ]]);

        $sheet = $this->load();

        $expected = [
            'A2' => [DataType::TYPE_NUMERIC, 42],
            'B2' => [DataType::TYPE_NUMERIC, 1234.5],
            'E2' => [DataType::TYPE_NULL, null],
            'F2' => [DataType::TYPE_NULL, null],
            // a decimal of Doctrine stays text, the writer does not guess numbers
            'G2' => [DataType::TYPE_STRING, '249.00'],
            'H2' => [DataType::TYPE_STRING, 'Huber Bakery'],
            'I2' => [DataType::TYPE_STRING, 'end'],
        ];

        foreach ($expected as $coordinate => $cell) {
            static::assertSame($cell, $this->cell($sheet, $coordinate), $coordinate);
        }

        // PhpSpreadsheet 1 reads the booleans of ODS from their text, the XML has their values
        static::assertSame(DataType::TYPE_BOOL, $sheet->getCell('C2')->getDataType());
        static::assertSame(DataType::TYPE_BOOL, $sheet->getCell('D2')->getDataType());
        $this->assertBooleansInXml($this->xml());
    }

    public function testDates(): void
    {
        $zurich = new \DateTimeZone('Europe/Zurich');
        $winter = new \DateTimeImmutable('2026-12-12 10:30:00', $zurich);
        $summer = new \DateTime('2026-07-01 14:15:30', $zurich);

        $this->export($this->createWriter($this->filename), [[
            'winter' => $winter,
            'summer' => $summer,
            // the default date format of DoctrineORMQuerySourceIterator
            'string' => $winter->format(\DateTimeInterface::RFC1123),
            'text' => 'Sun, 06 Dec 2026',
        ]]);

        $sheet = $this->load();

        // the time of the value, in winter and in summer, not converted to another time zone
        foreach (['A2' => '2026-12-12 10:30:00', 'B2' => '2026-07-01 14:15:30', 'C2' => '2026-12-12 10:30:00'] as $coordinate => $expected) {
            $cell = $sheet->getCell($coordinate);
            static::assertSame(DataType::TYPE_NUMERIC, $cell->getDataType(), $coordinate);
            static::assertSame($expected, self::dateTime((float) $cell->getValue()), $coordinate);

            if (null !== $this->dateFormat()) {
                static::assertSame($this->dateFormat(), $cell->getStyle()->getNumberFormat()->getFormatCode(), $coordinate);
            }
        }

        static::assertSame([DataType::TYPE_STRING, 'Sun, 06 Dec 2026'], $this->cell($sheet, 'D2'));
        $this->assertDatesInXml($this->xml());
    }

    public function testFormulasStayText(): void
    {
        $values = [
            'sum' => '=1+2',
            'link' => '=HYPERLINK("https://example.com","click")',
            'minus' => '-10% discount',
            'plus' => '+41 31 000 00 00',
            'at' => '@mention',
        ];
        $this->export($this->createWriter($this->filename), [$values]);

        $sheet = $this->load();
        foreach (['A2', 'B2', 'C2', 'D2', 'E2'] as $index => $coordinate) {
            static::assertSame([DataType::TYPE_STRING, array_values($values)[$index]], $this->cell($sheet, $coordinate), $coordinate);
        }

        $xml = $this->xml();
        static::assertDoesNotMatchRegularExpression('/<f[ >]/', $xml);
        static::assertStringNotContainsString('table:formula', $xml);
    }

    public function testNotANumberAndInfinityAreTexts(): void
    {
        $this->export($this->createWriter($this->filename), [['nan' => \NAN, 'infinity' => \INF, 'negative' => -\INF]]);

        $sheet = $this->load();
        foreach (['A2' => 'NAN', 'B2' => 'INF', 'C2' => '-INF'] as $coordinate => $text) {
            static::assertSame([DataType::TYPE_STRING, $text], $this->cell($sheet, $coordinate), $coordinate);
        }
    }

    public function testLongTextIsCut(): void
    {
        // two bytes per character: the limit counts characters
        $this->export($this->createWriter($this->filename), [['text' => str_repeat('é', 40000), 'short' => 'end']]);

        $sheet = $this->load();
        static::assertSame([DataType::TYPE_STRING, str_repeat('é', 32767)], $this->cell($sheet, 'A2'));
        static::assertSame([DataType::TYPE_STRING, 'end'], $this->cell($sheet, 'B2'));
    }

    public function testArrayIsRejected(): void
    {
        $writer = $this->createWriter($this->filename);
        $writer->open();

        $this->expectException(InvalidDataFormatException::class);
        $this->expectExceptionMessage('A value of a spreadsheet must be a scalar, a date, a Stringable or null, array given.');

        $writer->write(['tags' => ['a', 'b']]);
    }

    public function testObjectIsRejected(): void
    {
        $writer = $this->createWriter($this->filename);
        $writer->open();

        $this->expectException(InvalidDataFormatException::class);
        $this->expectExceptionMessage('A value of a spreadsheet must be a scalar, a date, a Stringable or null, stdClass given.');

        $writer->write(['object' => new \stdClass()]);
    }

    public function testExistingFileIsRejected(): void
    {
        touch($this->filename);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(\sprintf('The file "%s" already exists.', $this->filename));

        $this->createWriter($this->filename);
    }

    abstract protected function format(): string;

    abstract protected function createWriter(string $filename, bool $showHeaders = true, bool $showFilters = true): TypedWriterInterface;

    /**
     * The number format of the date cells as PhpSpreadsheet reads it, null if the format has none.
     */
    abstract protected function dateFormat(): ?string;

    /**
     * Checks the dates of testDates() in the XML of the sheet.
     */
    abstract protected function assertDatesInXml(string $xml): void;

    /**
     * Checks that C2 is true and D2 false in the XML of the sheet of testTypes().
     */
    protected function assertBooleansInXml(string $xml): void
    {
        if ('xlsx' === $this->format()) {
            static::assertMatchesRegularExpression('{<c r="C2"[^>]* t="b"><v>1</v></c>}', $xml);
            static::assertMatchesRegularExpression('{<c r="D2"[^>]* t="b"><v>0</v></c>}', $xml);
        } else {
            static::assertSame(1, preg_match_all('{office:value-type="boolean"[^>]* office:boolean-value="true"}', $xml));
            static::assertSame(1, preg_match_all('{office:value-type="boolean"[^>]* office:boolean-value="false"}', $xml));
        }
    }

    /**
     * @param array<array<mixed>> $rows
     */
    protected function export(TypedWriterInterface $writer, array $rows): void
    {
        $writer->open();
        foreach ($rows as $row) {
            $writer->write($row);
        }
        $writer->close();
    }

    /**
     * The date and time of an Excel date, rounded to the second like spreadsheet applications show it.
     */
    protected static function dateTime(float $excelDate): string
    {
        // 25569 is 1970-01-01
        return gmdate('Y-m-d H:i:s', (int) round(($excelDate - 25569) * 86400));
    }

    protected function load(): Worksheet
    {
        return IOFactory::createReader(ucfirst($this->format()))->load($this->filename)->getActiveSheet();
    }

    /**
     * The type and the value of a cell; PhpSpreadsheet reads the inline texts of OpenSpout as rich text.
     *
     * @return array{string, mixed}
     */
    protected function cell(Worksheet $sheet, string $coordinate): array
    {
        $cell = $sheet->getCell($coordinate);
        $value = $cell->getValue();

        if ($value instanceof RichText) {
            return [DataType::TYPE_STRING, $value->getPlainText()];
        }

        return [DataType::TYPE_INLINE === $cell->getDataType() ? DataType::TYPE_STRING : $cell->getDataType(), $value];
    }

    /**
     * The XML of the sheet.
     */
    protected function xml(): string
    {
        $zip = new \ZipArchive();
        static::assertTrue($zip->open($this->filename));

        $xml = $zip->getFromName('xlsx' === $this->format() ? 'xl/worksheets/sheet1.xml' : 'content.xml');
        $zip->close();
        static::assertIsString($xml);

        return $xml;
    }
}
