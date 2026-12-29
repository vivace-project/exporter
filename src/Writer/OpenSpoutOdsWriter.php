<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Writer;

use OpenSpout\Common\Entity\Cell\DateTimeCell;
use OpenSpout\Writer\AbstractWriterMultiSheets;
use OpenSpout\Writer\ODS\Options;
use OpenSpout\Writer\ODS\Writer;

/**
 * Writes an OpenDocument spreadsheet (ODS) with OpenSpout, with little memory for any number of rows.
 */
final class OpenSpoutOdsWriter extends AbstractOpenSpoutWriter
{
    public function getDefaultMimeType(): string
    {
        return 'application/vnd.oasis.opendocument.spreadsheet';
    }

    public function getFormat(): string
    {
        return 'ods';
    }

    protected function createWriter(string $temporaryDirectory): AbstractWriterMultiSheets
    {
        if (self::isOpenSpout4()) {
            $options = new Options();
            // @phpstan-ignore method.notFound (OpenSpout 4)
            $options->setTempFolder($temporaryDirectory);
        } else {
            $options = new Options(tempFolder: $temporaryDirectory);
        }

        return new Writer($options);
    }

    protected function createDateTimeCell(\DateTimeInterface $value): DateTimeCell
    {
        // OpenSpout before 5.17 converts a date to UTC: as a date in UTC, the time of the value stays as it is, like in XLSX
        return new DateTimeCell(new \DateTimeImmutable($value->format('Y-m-d H:i:s'), new \DateTimeZone('UTC')), null);
    }
}
