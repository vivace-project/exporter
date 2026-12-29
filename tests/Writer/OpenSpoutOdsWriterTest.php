<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Tests\Writer;

use Vivace\Exporter\Writer\OpenSpoutOdsWriter;

final class OpenSpoutOdsWriterTest extends OpenSpoutWriterTestCase
{
    public function testFiltersInXml(): void
    {
        $this->export($this->createWriter($this->filename), [['number' => 'C-1001', 'name' => 'Huber Bakery']]);

        static::assertStringContainsString('table:target-range-address="\'Worksheet\'.A1:\'Worksheet\'.B2" table:display-filter-buttons="true"', $this->xml());
    }

    protected function format(): string
    {
        return 'ods';
    }

    protected function createWriter(string $filename, bool $showHeaders = true, bool $showFilters = true, ?string $temporaryDirectory = null): OpenSpoutOdsWriter
    {
        return new OpenSpoutOdsWriter($filename, $showHeaders, $showFilters, $temporaryDirectory);
    }

    /**
     * OpenSpout writes no number formats in ODS; the applications show a date and a time.
     */
    protected function dateFormat(): ?string
    {
        return null;
    }

    protected function assertDatesInXml(string $xml): void
    {
        // the time of the value, not 09:30 or 12:15; OpenSpout before 5.17 writes it in UTC with a Z, since then without a time zone
        static::assertSame(2, preg_match_all('/office:value-type="date" calcext:value-type="date" office:date-value="2026-12-12T10:30:00Z?"/', $xml));
        static::assertSame(1, preg_match_all('/office:value-type="date" calcext:value-type="date" office:date-value="2026-07-01T14:15:30Z?"/', $xml));
    }
}
