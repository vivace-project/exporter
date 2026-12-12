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

namespace Vivace\Exporter\Writer;

/**
 * Writes an Excel workbook (XLSX) with PhpSpreadsheet, which keeps the whole workbook in memory.
 *
 * @author Willem Verspyck <willemverspyck@users.noreply.github.com>
 */
final class XlsxWriter extends AbstractPhpSpreadsheetWriter
{
    public function getDefaultMimeType(): string
    {
        return 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    }

    public function getFormat(): string
    {
        return 'xlsx';
    }

    protected function getWriterType(): string
    {
        return 'Xlsx';
    }
}
