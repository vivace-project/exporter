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

use PhpOffice\PhpSpreadsheet\Cell\CellAddress;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Exception as WriterException;

/**
 * Writes a spreadsheet with PhpSpreadsheet, which keeps the whole workbook in memory until close() saves it.
 *
 * @author Willem Verspyck <willemverspyck@users.noreply.github.com>
 *
 * @internal
 */
abstract class AbstractPhpSpreadsheetWriter implements TypedWriterInterface
{
    private string $filename;

    private ?Spreadsheet $spreadsheet = null;

    private ?Worksheet $worksheet = null;

    private int $position;

    private ColumnMapper $columnMapper;

    /**
     * @throws \LogicException
     * @throws \InvalidArgumentException
     */
    public function __construct(
        string $filename,
        private bool $showHeaders = true,
        private bool $showFilters = true,
    ) {
        if (!class_exists(Spreadsheet::class)) {
            throw new \LogicException(\sprintf('You need the "phpoffice/phpspreadsheet" package in order to use the %s export.', strtoupper($this->getFormat())));
        }

        if (is_file($filename)) {
            throw new \InvalidArgumentException(\sprintf('The file "%s" already exists.', $filename));
        }

        $this->filename = $filename;
        $this->position = 1;
        $this->columnMapper = new ColumnMapper();
    }

    public function open(): void
    {
        $this->spreadsheet = new Spreadsheet();

        $this->worksheet = $this->spreadsheet->getActiveSheet();
        $this->position = 1;
        $this->columnMapper->reset();
    }

    /**
     * @throws WriterException
     */
    public function close(): void
    {
        if ($this->showHeaders && $this->showFilters) {
            $this->getWorksheet()->setAutoFilter($this->getWorksheet()->calculateWorksheetDimension());
            $this->getWorksheet()->setSelectedCell('A1');
        }

        $excelWriter = IOFactory::createWriter($this->getSpreadsheet(), $this->getWriterType());
        $excelWriter->save($this->filename);

        // Free the memory of the workbook, the writer may be a long-living shared service
        $this->getSpreadsheet()->disconnectWorksheets();
        $this->spreadsheet = null;
        $this->worksheet = null;
    }

    public function write(array $data): void
    {
        $data = $this->columnMapper->map($data);

        if (1 === $this->position && $this->showHeaders) {
            $this->addHeaders($data);

            ++$this->position;
        }

        $column = 1;

        foreach ($data as $value) {
            $cell = CellAddress::fromColumnAndRow($column, $this->position);
            $value = SpreadsheetValue::normalize($value);

            if ($value instanceof \DateTimeInterface) {
                // DateTime fields must be converted in order to work properly
                $this->getWorksheet()->getStyle($cell)
                    ->getNumberFormat()
                    ->setFormatCode(\sprintf('%s hh:mm:ss', NumberFormat::FORMAT_DATE_DDMMYYYY));

                $this->getWorksheet()->setCellValueExplicit($cell, Date::PHPToExcel($value), DataType::TYPE_NUMERIC);
            } else {
                $this->getWorksheet()->setCellValueExplicit($cell, $value, $this->getDataType($value));
            }

            ++$column;
        }

        ++$this->position;
    }

    /**
     * The writer type of PhpSpreadsheet, for IOFactory::createWriter().
     */
    abstract protected function getWriterType(): string;

    /**
     * @param array<mixed> $data
     */
    private function addHeaders(array $data): void
    {
        $column = 1;

        foreach (array_keys($data) as $value) {
            $this->getWorksheet()->setCellValueExplicit(
                CellAddress::fromColumnAndRow($column, $this->position),
                SpreadsheetValue::text((string) $value),
                DataType::TYPE_STRING
            );

            ++$column;
        }
    }

    /**
     * Get the type of the Spreadsheet cell, for values that are not a date.
     */
    private function getDataType(bool|int|float|string|null $value): string
    {
        if (null === $value) {
            return DataType::TYPE_NULL;
        }

        if (\is_bool($value)) {
            return DataType::TYPE_BOOL;
        }

        if (\is_string($value)) {
            return DataType::TYPE_STRING;
        }

        return DataType::TYPE_NUMERIC;
    }

    private function getWorksheet(): Worksheet
    {
        if (null === $this->worksheet) {
            throw new \LogicException('You MUST open the worksheet first');
        }

        return $this->worksheet;
    }

    private function getSpreadsheet(): Spreadsheet
    {
        if (null === $this->spreadsheet) {
            throw new \LogicException('You MUST open the spreadsheet first');
        }

        return $this->spreadsheet;
    }
}
