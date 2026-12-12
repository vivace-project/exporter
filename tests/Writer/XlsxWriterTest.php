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
use Vivace\Exporter\Writer\XlsxWriter;

final class XlsxWriterTest extends SpreadsheetWriterTestCase
{
    private string $filenameCsv;

    protected function setUp(): void
    {
        parent::setUp();
        $this->filenameCsv = $this->filename.'.csv';
    }

    protected function tearDown(): void
    {
        if (is_file($this->filenameCsv)) {
            unlink($this->filenameCsv);
        }

        parent::tearDown();
    }

    public function testValidDataFormat(): void
    {
        $writer = new XlsxWriter($this->filename, false);
        $writer->open();

        $writer->write(['firstname' => 'john "2', 'lastname' => 'doe', 'age' => '1']);
        $writer->close();

        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($this->filename);

        $excelWriter = IOFactory::createWriter($spreadsheet, 'Csv');
        $excelWriter->save($this->filenameCsv);

        $expected = \sprintf('"john ""2","doe","1"%s', \PHP_EOL);

        static::assertSame($expected, file_get_contents($this->filenameCsv));
    }

    public function testWithHeaders(): void
    {
        $writer = new XlsxWriter($this->filename);
        $writer->open();

        $writer->write(['firtname' => 'john "2', 'surname' => 'doe', 'year' => '1']);
        $writer->close();

        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($this->filename);

        $excelWriter = IOFactory::createWriter($spreadsheet, 'Csv');
        $excelWriter->save($this->filenameCsv);

        $expected = \sprintf('"firtname","surname","year"%s"john ""2","doe","1"%s', \PHP_EOL, \PHP_EOL);

        static::assertSame($expected, file_get_contents($this->filenameCsv));
    }

    protected function format(): string
    {
        return 'xlsx';
    }

    protected function createWriter(string $filename, bool $showHeaders = true, bool $showFilters = true): XlsxWriter
    {
        return new XlsxWriter($filename, $showHeaders, $showFilters);
    }

    protected function dateFormat(): string
    {
        return 'dd/mm/yyyy hh:mm:ss';
    }

    protected function assertDatesInXml(string $xml): void
    {
        // numbers with a style, the Excel date of the time of the value; PhpSpreadsheet 4.3 and later writes all
        // digits of a float
        static::assertMatchesRegularExpression('{<c r="A2" s="[1-9]\d*"><v>46368\.4375</v></c>}', $xml);
        static::assertMatchesRegularExpression('{<c r="B2" s="[1-9]\d*"><v>46204\.594097222\d*</v></c>}', $xml);
        static::assertMatchesRegularExpression('{<c r="C2" s="[1-9]\d*"><v>46368\.4375</v></c>}', $xml);
    }
}
