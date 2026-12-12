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
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AbstractWriterMultiSheets;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Writes an Excel workbook (XLSX) with OpenSpout, with little memory for any number of rows.
 */
final class OpenSpoutXlsxWriter extends AbstractOpenSpoutWriter
{
    /**
     * The format of the date cells, the same as with XlsxWriter.
     */
    private const DATE_FORMAT = 'dd/mm/yyyy hh:mm:ss';

    private ?Style $dateStyle = null;

    public function getDefaultMimeType(): string
    {
        return 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    }

    public function getFormat(): string
    {
        return 'xlsx';
    }

    protected function createWriter(string $temporaryDirectory): AbstractWriterMultiSheets
    {
        if (self::isOpenSpout4()) {
            $options = new Options();
            // @phpstan-ignore method.notFound (OpenSpout 4)
            $options->setTempFolder($temporaryDirectory);

            // OpenSpout 4 adds the font of the other cells
            // @phpstan-ignore method.notFound (OpenSpout 4)
            $this->dateStyle = (new Style())->setFormat(self::DATE_FORMAT);
        } else {
            $options = new Options(tempFolder: $temporaryDirectory);
            $this->dateStyle = new Style(
                fontSize: Options::DEFAULT_FONT_SIZE,
                fontName: Options::DEFAULT_FONT_NAME,
                format: self::DATE_FORMAT,
            );
        }

        return new Writer($options);
    }

    protected function createDateTimeCell(\DateTimeInterface $value): DateTimeCell
    {
        // the time of the value, without a conversion to another time zone
        return new DateTimeCell($value, $this->dateStyle);
    }
}
