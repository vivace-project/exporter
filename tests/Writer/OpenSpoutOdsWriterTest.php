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
        // OpenSpout writes dates in UTC: the time of the value, not 09:30 or 12:15
        static::assertSame(2, substr_count($xml, 'office:value-type="date" calcext:value-type="date" office:date-value="2026-12-12T10:30:00Z"'));
        static::assertSame(1, substr_count($xml, 'office:value-type="date" calcext:value-type="date" office:date-value="2026-07-01T14:15:30Z"'));
    }
}
