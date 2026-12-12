<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Tests\Writer;

use Vivace\Exporter\Writer\OpenSpoutXlsxWriter;

final class OpenSpoutXlsxWriterTest extends OpenSpoutWriterTestCase
{
    protected function format(): string
    {
        return 'xlsx';
    }

    protected function createWriter(string $filename, bool $showHeaders = true, bool $showFilters = true, ?string $temporaryDirectory = null): OpenSpoutXlsxWriter
    {
        return new OpenSpoutXlsxWriter($filename, $showHeaders, $showFilters, $temporaryDirectory);
    }

    protected function dateFormat(): string
    {
        return 'dd/mm/yyyy hh:mm:ss';
    }

    protected function assertDatesInXml(string $xml): void
    {
        // numbers with a style, the Excel date of the time of the value
        static::assertMatchesRegularExpression('{<c r="A2" s="[1-9]\d*"><v>46368\.4375</v></c>}', $xml);
        static::assertMatchesRegularExpression('{<c r="B2" s="[1-9]\d*"><v>46204\.594097222</v></c>}', $xml);
        static::assertMatchesRegularExpression('{<c r="C2" s="[1-9]\d*"><v>46368\.4375</v></c>}', $xml);
    }
}
