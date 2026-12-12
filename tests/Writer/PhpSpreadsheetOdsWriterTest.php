<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Tests\Writer;

use Vivace\Exporter\Writer\PhpSpreadsheetOdsWriter;

final class PhpSpreadsheetOdsWriterTest extends SpreadsheetWriterTestCase
{
    public function testOlderPhpSpreadsheetIsRejected(): void
    {
        if (PhpSpreadsheetOdsWriter::isPhpSpreadsheetSupported()) {
            static::markTestSkipped('PhpSpreadsheet 5.10 or later is installed.');
        }

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('You need the "phpoffice/phpspreadsheet" package in version 5.10 or later in order to use the ODS export.');

        new PhpSpreadsheetOdsWriter($this->filename);
    }

    public function testFiltersInXml(): void
    {
        $this->export($this->createWriter($this->filename), [['number' => 'C-1001', 'name' => 'Huber Bakery']]);

        static::assertStringContainsString('table:display-filter-buttons="true" table:target-range-address="\'Worksheet\'.A1:B2"', $this->xml());
    }

    protected function format(): string
    {
        return 'ods';
    }

    protected function createWriter(string $filename, bool $showHeaders = true, bool $showFilters = true): PhpSpreadsheetOdsWriter
    {
        if (!PhpSpreadsheetOdsWriter::isPhpSpreadsheetSupported()) {
            static::markTestSkipped('The writer needs PhpSpreadsheet 5.10 or later.');
        }

        return new PhpSpreadsheetOdsWriter($filename, $showHeaders, $showFilters);
    }

    /**
     * PhpSpreadsheet writes a date format of its own to ODS, and reads it back differently from version to version.
     */
    protected function dateFormat(): ?string
    {
        return null;
    }

    protected function assertDatesInXml(string $xml): void
    {
        // the time of the value, without a time zone
        static::assertSame(2, substr_count($xml, 'office:value-type="date" office:date-value="2026-12-12T10:30:00"'));
        static::assertSame(1, substr_count($xml, 'office:value-type="date" office:date-value="2026-07-01T14:15:30"'));
    }
}
