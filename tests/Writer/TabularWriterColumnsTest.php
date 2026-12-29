<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 *
 * ---------------------------------------------------------------
 *
 * Originally part of the Sonata Project package.
 * (c) Thomas Rabaix <thomas.rabaix@sonata-project.org>
 */

namespace Vivace\Exporter\Tests\Writer;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vivace\Exporter\Exception\InvalidDataFormatException;
use Vivace\Exporter\Writer\CsvWriter;
use Vivace\Exporter\Writer\OpenSpoutOdsWriter;
use Vivace\Exporter\Writer\OpenSpoutXlsxWriter;
use Vivace\Exporter\Writer\PhpSpreadsheetOdsWriter;
use Vivace\Exporter\Writer\WriterInterface;
use Vivace\Exporter\Writer\XlsWriter;
use Vivace\Exporter\Writer\XlsxWriter;
use Vivace\Exporter\Writer\XmlExcelWriter;

/**
 * The tabular writers write the values of a row by position, under the headers of the first row.
 */
final class TabularWriterColumnsTest extends TestCase
{
    private const ROWS = [
        ['name' => 'alice', 'email' => 'a@x'],
        ['email' => 'b@x', 'name' => 'bob'],
        ['name' => 'carol'],
    ];

    private string $filename;

    protected function setUp(): void
    {
        $this->filename = sys_get_temp_dir().'/vivace_exporter_columns_'.bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (is_file($this->filename)) {
            unlink($this->filename);
        }
    }

    public function testCsvWriter(): void
    {
        static::assertSame("name,email\nalice,a@x\nbob,b@x\ncarol,\n", $this->export(new CsvWriter($this->filename)));
    }

    public function testXlsWriter(): void
    {
        $content = $this->export(new XlsWriter($this->filename));

        static::assertStringContainsString('<tr><td>bob</td><td>b@x</td></tr><tr><td>carol</td><td></td></tr>', $content);
    }

    public function testXlsxWriter(): void
    {
        $this->export(new XlsxWriter($this->filename, true, false));

        static::assertSame(
            [['name', 'email'], ['alice', 'a@x'], ['bob', 'b@x'], ['carol', null]],
            IOFactory::load($this->filename)->getActiveSheet()->toArray(null, true, false)
        );
    }

    public function testOpenSpoutXlsxWriter(): void
    {
        if (!OpenSpoutWriterTestCase::isOpenSpoutInstalled()) {
            static::markTestSkipped('OpenSpout is not installed.');
        }

        $this->export(new OpenSpoutXlsxWriter($this->filename, true, false));

        static::assertSame(
            [['name', 'email'], ['alice', 'a@x'], ['bob', 'b@x'], ['carol', null]],
            IOFactory::createReader('Xlsx')->load($this->filename)->getActiveSheet()->toArray(null, true, false)
        );
    }

    public function testOpenSpoutOdsWriter(): void
    {
        if (!OpenSpoutWriterTestCase::isOpenSpoutInstalled()) {
            static::markTestSkipped('OpenSpout is not installed.');
        }

        $this->export(new OpenSpoutOdsWriter($this->filename, true, false));

        static::assertSame(
            [['name', 'email'], ['alice', 'a@x'], ['bob', 'b@x'], ['carol', null]],
            IOFactory::createReader('Ods')->load($this->filename)->getActiveSheet()->toArray(null, true, false)
        );
    }

    public function testPhpSpreadsheetOdsWriter(): void
    {
        if (!PhpSpreadsheetOdsWriter::isPhpSpreadsheetSupported()) {
            static::markTestSkipped('The writer needs PhpSpreadsheet 5.10 or later.');
        }

        $this->export(new PhpSpreadsheetOdsWriter($this->filename, true, false));

        static::assertSame(
            [['name', 'email'], ['alice', 'a@x'], ['bob', 'b@x'], ['carol', null]],
            IOFactory::createReader('Ods')->load($this->filename)->getActiveSheet()->toArray(null, true, false)
        );
    }

    public function testXmlExcelWriter(): void
    {
        $content = $this->export(new XmlExcelWriter($this->filename));

        static::assertStringContainsString('<Row><Cell><Data ss:Type="String">bob</Data></Cell><Cell><Data ss:Type="String">b@x</Data></Cell></Row>', $content);
        static::assertStringContainsString('<Row><Cell><Data ss:Type="String">carol</Data></Cell><Cell><Data ss:Type="String"></Data></Cell></Row>', $content);
    }

    public function testRowWithAnUnknownKeyIsRejected(): void
    {
        $writer = new CsvWriter($this->filename);
        $writer->open();
        $writer->write(['name' => 'alice']);

        $this->expectException(InvalidDataFormatException::class);

        $writer->write(['name' => 'bob', 'email' => 'b@x']);
    }

    /**
     * @param \Closure(string): WriterInterface $createWriter
     */
    #[DataProvider('provideWriterIsReusedWithOtherColumnsCases')]
    public function testWriterIsReusedWithOtherColumns(\Closure $createWriter, string $readerType): void
    {
        $writer = $createWriter($this->filename);
        $this->export($writer);

        $writer->open();
        $writer->write(['sku' => 'p1', 'title' => 'Pen']);
        $writer->write(['title' => 'Ink', 'sku' => 'p2']);
        $writer->close();

        static::assertSame(
            [['sku', 'title'], ['p1', 'Pen'], ['p2', 'Ink']],
            IOFactory::createReader($readerType)->load($this->filename)->getActiveSheet()->toArray(null, true, false)
        );
    }

    /**
     * @return iterable<array{\Closure(string): WriterInterface, string}>
     */
    public static function provideWriterIsReusedWithOtherColumnsCases(): iterable
    {
        yield [static fn (string $filename): WriterInterface => new CsvWriter($filename), 'Csv'];
        yield [static fn (string $filename): WriterInterface => new XlsWriter($filename), 'Html'];
        yield [static fn (string $filename): WriterInterface => new XlsxWriter($filename), 'Xlsx'];
        yield [static fn (string $filename): WriterInterface => new XmlExcelWriter($filename), 'Xml'];

        if (OpenSpoutWriterTestCase::isOpenSpoutInstalled()) {
            yield [static fn (string $filename): WriterInterface => new OpenSpoutXlsxWriter($filename), 'Xlsx'];
            yield [static fn (string $filename): WriterInterface => new OpenSpoutOdsWriter($filename), 'Ods'];
        }

        if (PhpSpreadsheetOdsWriter::isPhpSpreadsheetSupported()) {
            yield [static fn (string $filename): WriterInterface => new PhpSpreadsheetOdsWriter($filename), 'Ods'];
        }
    }

    public function testMissingValueOfAColumnWithAGivenType(): void
    {
        $writer = new XmlExcelWriter($this->filename, true, ['age' => 'Number']);
        $writer->open();
        $writer->write(['name' => 'alice', 'age' => 30]);
        $writer->write(['name' => 'bob']);
        $writer->close();

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertStringContainsString('<Row><Cell><Data ss:Type="String">bob</Data></Cell><Cell/></Row>', $content);

        static::assertSame(
            [['name', 'age'], ['alice', 30], ['bob', null]],
            IOFactory::createReader('Xml')->load($this->filename)->getActiveSheet()->toArray(null, true, false)
        );
    }

    private function export(WriterInterface $writer): string
    {
        $writer->open();
        foreach (self::ROWS as $row) {
            $writer->write($row);
        }
        $writer->close();

        $content = file_get_contents($this->filename);
        static::assertIsString($content);

        return $content;
    }
}
