<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Writer;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AbstractWriterMultiSheets;
use OpenSpout\Writer\AutoFilter;
use Vivace\Exporter\Exception\RuntimeException;

/**
 * Writes a spreadsheet with OpenSpout, which keeps only the current row in memory: the rows go to a
 * temporary directory, close() zips them and copies the file to the target. Each export gets its own
 * directory (random name, mode 0700) in the temporary directory of the writer, or of the system; it is
 * removed by close(), by the next open(), when the writer is destroyed and at the end of the process.
 *
 * Works with OpenSpout 4.28 and 5.
 *
 * @internal
 */
abstract class AbstractOpenSpoutWriter implements TypedWriterInterface
{
    /**
     * The name of the sheet, the same as with PhpSpreadsheet.
     */
    private const SHEET_NAME = 'Worksheet';

    /**
     * The temporary directories of the exports that are open, with the process that created them.
     *
     * @var array<string, int|false>
     */
    private static array $openDirectories = [];

    private static bool $shutdownFunctionRegistered = false;

    private static ?bool $openSpout4 = null;

    private ?AbstractWriterMultiSheets $writer = null;

    private ?string $directory = null;

    /**
     * The file OpenSpout writes, in the temporary directory.
     */
    private ?string $file = null;

    private ColumnMapper $columnMapper;

    /**
     * The number of columns, null before the first row.
     */
    private ?int $columns = null;

    /**
     * The number of rows written, with the header line.
     */
    private int $rows = 0;

    /**
     * @param string|null $temporaryDirectory where the writer keeps the files of an export until close(),
     *                                        null for the temporary directory of the system
     *
     * @throws \LogicException           if the openspout/openspout package or the zip extension is missing
     * @throws \InvalidArgumentException if the file exists already
     */
    public function __construct(
        private string $filename,
        private bool $showHeaders = true,
        private bool $showFilters = true,
        private ?string $temporaryDirectory = null,
    ) {
        if (!class_exists(AbstractWriterMultiSheets::class)) {
            throw new \LogicException(\sprintf('You need the "openspout/openspout" package in order to use the %s export.', $this->name()));
        }

        // OpenSpout needs it, and an application may have disabled the platform check of Composer
        if (!\extension_loaded('zip')) {
            throw new \LogicException(\sprintf('You need the "zip" extension of PHP in order to use the %s export.', $this->name()));
        }

        if (is_file($filename)) {
            throw new \InvalidArgumentException(\sprintf('The file "%s" already exists.', $filename));
        }

        $this->columnMapper = new ColumnMapper();
    }

    public function __destruct()
    {
        $this->discard();
    }

    /**
     * @throws RuntimeException if the temporary directory cannot be created
     */
    public function open(): void
    {
        // an export that was not closed, for example after an exception
        $this->discard();

        $this->columnMapper->reset();
        $this->columns = null;
        $this->rows = 0;

        $directory = $this->createDirectory();
        $this->directory = $directory;
        $this->file = $directory.\DIRECTORY_SEPARATOR.'export.'.$this->getFormat();

        $writer = $this->createWriter($directory);
        $writer->openToFile($this->file);
        $writer->getCurrentSheet()->setName(self::SHEET_NAME);
        $this->writer = $writer;
    }

    public function write(array $data): void
    {
        $writer = $this->getWriter();
        $data = $this->columnMapper->map($data);

        if (null === $this->columns) {
            $this->columns = \count($data);

            if ($this->showHeaders) {
                $headers = [];
                foreach (array_keys($data) as $key) {
                    $headers[] = new Cell\StringCell(SpreadsheetValue::text((string) $key), null);
                }

                $writer->addRow(new Row($headers));
                ++$this->rows;
            }
        }

        $cells = [];
        foreach ($data as $value) {
            $cells[] = $this->createCell(SpreadsheetValue::normalize($value));
        }

        $writer->addRow(new Row($cells));
        ++$this->rows;
    }

    /**
     * @throws RuntimeException if the file cannot be written completely to the target
     */
    public function close(): void
    {
        $writer = $this->getWriter();
        $file = (string) $this->file;

        try {
            // from the header line to the last row, the header line counts as a row
            if ($this->showHeaders && $this->showFilters && null !== $this->columns && $this->columns > 0) {
                $writer->getCurrentSheet()->setAutoFilter(new AutoFilter(0, 1, $this->columns - 1, max(1, $this->rows)));
            }

            $writer->close();
            $this->writer = null;

            $this->copy($file);
        } finally {
            $this->discard();
        }
    }

    /**
     * @param non-empty-string $temporaryDirectory
     */
    abstract protected function createWriter(string $temporaryDirectory): AbstractWriterMultiSheets;

    abstract protected function createDateTimeCell(\DateTimeInterface $value): Cell\DateTimeCell;

    /**
     * OpenSpout 4 has mutable options and styles with setters, OpenSpout 5 readonly ones with constructor
     * arguments.
     */
    final protected static function isOpenSpout4(): bool
    {
        return self::$openSpout4 ??= !(new \ReflectionClass(Style::class))->isReadOnly();
    }

    private function createCell(bool|int|float|string|\DateTimeInterface|null $value): Cell
    {
        // a text is never a formula: Cell::fromValue() would make one of "=1+2"
        return match (true) {
            null === $value => new Cell\EmptyCell(null, null),
            \is_bool($value) => new Cell\BooleanCell($value, null),
            \is_string($value) => new Cell\StringCell($value, null),
            $value instanceof \DateTimeInterface => $this->createDateTimeCell($value),
            default => new Cell\NumericCell($value, null),
        };
    }

    /**
     * @return non-empty-string
     */
    private function createDirectory(): string
    {
        $parent = rtrim($this->temporaryDirectory ?? sys_get_temp_dir(), '/\\');
        $directory = $parent.\DIRECTORY_SEPARATOR.'vivace-exporter-'.bin2hex(random_bytes(8));

        if (!@mkdir($directory, 0o700)) {
            throw new RuntimeException(\sprintf('The temporary directory "%s" of the %s export cannot be created.', $directory, $this->name()));
        }

        self::$openDirectories[$directory] = getmypid();

        if (!self::$shutdownFunctionRegistered) {
            // also after a fatal error, when no destructor runs
            register_shutdown_function(static function (): void {
                foreach (self::$openDirectories as $directory => $process) {
                    // a forked process must not remove the directories of its parent
                    if (getmypid() === $process) {
                        self::removeDirectory($directory);
                    }
                }
            });
            self::$shutdownFunctionRegistered = true;
        }

        return $directory;
    }

    /**
     * Copies the file to the target; a target that takes only a part of it, such as a full disk, must not
     * look like a complete export.
     */
    private function copy(string $file): void
    {
        $size = filesize($file);
        $source = fopen($file, 'r');
        if (false === $size || false === $source) {
            throw new RuntimeException(\sprintf('The %s export cannot be read from the temporary directory.', $this->name()));
        }

        try {
            $target = @fopen($this->filename, 'w');
            if (false === $target) {
                throw new RuntimeException(\sprintf('The file "%s" cannot be opened for writing.', $this->filename));
            }

            $copied = stream_copy_to_stream($source, $target);
            $closed = fclose($target);
        } finally {
            fclose($source);
        }

        if ($copied !== $size || !$closed) {
            throw new RuntimeException(\sprintf('The %s export was not written completely to "%s".', $this->name(), $this->filename));
        }
    }

    /**
     * Ends the current export without output and removes its temporary files.
     */
    private function discard(): void
    {
        // without close(), which would zip what was written: OpenSpout closes its files when it is destroyed
        $this->writer = null;

        if (null !== $this->directory) {
            self::removeDirectory($this->directory);
            unset(self::$openDirectories[$this->directory]);
            $this->directory = null;
        }

        $this->file = null;
    }

    private static function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            \assert($item instanceof \SplFileInfo);
            $item->isDir() && !$item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        @rmdir($directory);
    }

    /**
     * The name of the format in messages.
     */
    private function name(): string
    {
        return strtoupper($this->getFormat());
    }

    private function getWriter(): AbstractWriterMultiSheets
    {
        if (null === $this->writer) {
            throw new \LogicException('You MUST open the file first');
        }

        return $this->writer;
    }
}
