<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Writer;

use Composer\InstalledVersions;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Writes an OpenDocument spreadsheet (ODS) with PhpSpreadsheet, which keeps the whole workbook in memory.
 *
 * It needs PhpSpreadsheet 5.10 or later: older versions write a date to ODS as a number.
 */
final class PhpSpreadsheetOdsWriter extends AbstractPhpSpreadsheetWriter
{
    /**
     * @throws \LogicException           if the phpoffice/phpspreadsheet package is missing or older than 5.10
     * @throws \InvalidArgumentException if the file exists already
     */
    public function __construct(
        string $filename,
        bool $showHeaders = true,
        bool $showFilters = true,
    ) {
        parent::__construct($filename, $showHeaders, $showFilters);

        if (!self::isPhpSpreadsheetSupported()) {
            throw new \LogicException('You need the "phpoffice/phpspreadsheet" package in version 5.10 or later in order to use the ODS export.');
        }
    }

    /**
     * Whether the installed PhpSpreadsheet writes ODS as this writer needs it: from version 5.10 on.
     *
     * @internal
     */
    public static function isPhpSpreadsheetSupported(): bool
    {
        if (!class_exists(Spreadsheet::class) || !InstalledVersions::isInstalled('phpoffice/phpspreadsheet')) {
            return false;
        }

        return version_compare((string) InstalledVersions::getVersion('phpoffice/phpspreadsheet'), '5.10.0.0-dev', '>=');
    }

    public function getDefaultMimeType(): string
    {
        return 'application/vnd.oasis.opendocument.spreadsheet';
    }

    public function getFormat(): string
    {
        return 'ods';
    }

    protected function getWriterType(): string
    {
        return 'Ods';
    }
}
