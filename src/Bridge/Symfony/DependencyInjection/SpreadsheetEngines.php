<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Bridge\Symfony\DependencyInjection;

use OpenSpout\Writer\XLSX\Writer as OpenSpoutWriter;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Vivace\Exporter\Writer\OpenSpoutOdsWriter;
use Vivace\Exporter\Writer\OpenSpoutXlsxWriter;
use Vivace\Exporter\Writer\PhpSpreadsheetOdsWriter;
use Vivace\Exporter\Writer\TypedWriterInterface;
use Vivace\Exporter\Writer\XlsxWriter;

/**
 * Chooses the library of the XLSX and ODS writers of the bundle, from the "engine" option of the writer and the
 * libraries that are installed.
 *
 * @internal
 */
final class SpreadsheetEngines
{
    public const AUTO = 'auto';

    public const PHPSPREADSHEET = 'phpspreadsheet';

    public const OPENSPOUT = 'openspout';

    /**
     * The values of the "engine" option.
     */
    public const ENGINES = [self::AUTO, self::PHPSPREADSHEET, self::OPENSPOUT];

    /**
     * The formats of the writers with an engine.
     */
    public const FORMATS = ['xlsx', 'ods'];

    /**
     * @param bool $phpSpreadsheet    whether PhpSpreadsheet is installed
     * @param bool $openSpout         whether OpenSpout is installed, with the zip extension
     * @param bool $phpSpreadsheetOds whether the installed PhpSpreadsheet writes ODS, from version 5.10 on
     */
    public function __construct(
        private bool $phpSpreadsheet,
        private bool $openSpout,
        private bool $phpSpreadsheetOds,
    ) {
    }

    /**
     * The libraries of this installation. OpenSpout needs the zip extension, which an application with a disabled
     * platform check of Composer may not have.
     */
    public static function installed(): self
    {
        return new self(
            class_exists(Spreadsheet::class),
            class_exists(OpenSpoutWriter::class) && \extension_loaded('zip'),
            PhpSpreadsheetOdsWriter::isPhpSpreadsheetSupported(),
        );
    }

    /**
     * Whether a writer can use the library of an engine; for "auto", whether it can use any of them.
     */
    public function isAvailable(string $format, string $engine): bool
    {
        return null !== $this->resolve($format, $engine);
    }

    /**
     * The engine of a writer: the configured one, or for "auto" the installed library. With both libraries, "auto"
     * is PhpSpreadsheet for XLSX, as before there was a choice, and OpenSpout for ODS, which needs much less memory.
     *
     * @return self::PHPSPREADSHEET|self::OPENSPOUT|null null if the writer cannot use the library
     */
    public function resolve(string $format, string $engine): ?string
    {
        $phpSpreadsheet = 'ods' === $format ? $this->phpSpreadsheetOds : $this->phpSpreadsheet;

        if (self::PHPSPREADSHEET === $engine) {
            return $phpSpreadsheet ? $engine : null;
        }

        if (self::OPENSPOUT === $engine) {
            return $this->openSpout ? $engine : null;
        }

        if ($phpSpreadsheet && $this->openSpout) {
            return 'xlsx' === $format ? self::PHPSPREADSHEET : self::OPENSPOUT;
        }

        if ($phpSpreadsheet) {
            return self::PHPSPREADSHEET;
        }

        return $this->openSpout ? self::OPENSPOUT : null;
    }

    /**
     * @param self::PHPSPREADSHEET|self::OPENSPOUT $engine
     *
     * @return class-string<TypedWriterInterface>
     */
    public static function writerClass(string $format, string $engine): string
    {
        if ('xlsx' === $format) {
            return self::OPENSPOUT === $engine ? OpenSpoutXlsxWriter::class : XlsxWriter::class;
        }

        if ('ods' === $format) {
            return self::OPENSPOUT === $engine ? OpenSpoutOdsWriter::class : PhpSpreadsheetOdsWriter::class;
        }

        throw new \InvalidArgumentException(\sprintf('The "%s" writer has no engine.', $format));
    }
}
