<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Tests\Writer;

use Composer\InstalledVersions;
use Vivace\Exporter\Exception\InvalidDataFormatException;
use Vivace\Exporter\Exception\RuntimeException;
use Vivace\Exporter\Tests\Writer\Fixtures\ShortWriteStream;
use Vivace\Exporter\Writer\AbstractOpenSpoutWriter;

/**
 * The temporary directory and the copy to the target of the OpenSpout writers.
 */
abstract class OpenSpoutWriterTestCase extends SpreadsheetWriterTestCase
{
    private ?string $temporaryDirectory = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (!self::isOpenSpoutInstalled()) {
            static::markTestSkipped('OpenSpout is not installed.');
        }
    }

    protected function tearDown(): void
    {
        if (null !== $this->temporaryDirectory && is_dir($this->temporaryDirectory)) {
            // also what a failed test left
            $items = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->temporaryDirectory, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($items as $item) {
                \assert($item instanceof \SplFileInfo);
                $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            }
            rmdir($this->temporaryDirectory);
        }

        parent::tearDown();
    }

    /**
     * OpenSpout is a development requirement, but the tests on PHP 8.2 run without it: all its versions for PHP 8.2
     * have a security advisory, and Composer installs none of them.
     */
    public static function isOpenSpoutInstalled(): bool
    {
        return InstalledVersions::isInstalled('openspout/openspout');
    }

    public function testTemporaryDirectoryOfTheSystem(): void
    {
        $before = $this->temporaryDirectories(sys_get_temp_dir());

        $writer = $this->createWriter($this->filename);
        $writer->open();
        $writer->write(['name' => 'alice']);

        $created = array_values(array_diff($this->temporaryDirectories(sys_get_temp_dir()), $before));
        static::assertCount(1, $created);
        static::assertSame(0o700, fileperms($created[0]) & 0o777);

        $writer->close();

        static::assertSame($before, $this->temporaryDirectories(sys_get_temp_dir()));
        static::assertFileExists($this->filename);
    }

    public function testOwnTemporaryDirectory(): void
    {
        $parent = $this->createTemporaryDirectory();
        $before = $this->temporaryDirectories(sys_get_temp_dir());

        $writer = $this->createWriter($this->filename, true, true, $parent);
        $writer->open();
        $writer->write(['name' => 'alice']);

        static::assertCount(1, $this->temporaryDirectories($parent));
        static::assertSame($before, $this->temporaryDirectories(sys_get_temp_dir()));

        $writer->close();

        static::assertSame([], $this->temporaryDirectories($parent));
        static::assertSame([['name'], ['alice']], $this->load()->toArray(null, false, false));
    }

    public function testTemporaryDirectoryIsRemovedWhenTheWriterIsDestroyedAfterAnException(): void
    {
        $parent = $this->createTemporaryDirectory();

        $writer = $this->createWriter($this->filename, true, true, $parent);
        $writer->open();
        $writer->write(['name' => 'alice']);

        try {
            $writer->write(['name' => ['alice']]);
            static::fail('An array must be rejected.');
        } catch (InvalidDataFormatException) {
        }

        static::assertCount(1, $this->temporaryDirectories($parent));

        unset($writer);

        static::assertSame([], $this->temporaryDirectories($parent));
        static::assertFileDoesNotExist($this->filename);
    }

    /**
     * A fatal error, such as the memory or the time limit, ends the process without destructors.
     */
    public function testTemporaryDirectoryIsRemovedAtTheEndOfTheProcessAfterAFatalError(): void
    {
        $parent = $this->createTemporaryDirectory();
        $script = \sprintf(
            <<<'PHP'
                require %s;
                $writer = new %s(%s, true, true, %s);
                $writer->open();
                $writer->write(['name' => 'alice']);
                echo count(glob(%4$s.'/vivace-exporter-*')), "\n";
                ini_set('memory_limit', '32M');
                $memory = str_repeat('x', 64 * 1024 * 1024);
                PHP,
            var_export(\dirname(__DIR__, 2).'/vendor/autoload.php', true),
            $this->createWriter($this->filename)::class,
            var_export($this->filename, true),
            var_export($parent, true),
        );

        exec(\sprintf('%s -d display_errors=stderr -r %s 2>/dev/null', escapeshellarg(\PHP_BINARY), escapeshellarg($script)), $output, $code);

        static::assertSame(['1'], $output, 'the export was started');
        static::assertSame(255, $code, 'the process ended with a fatal error');
        static::assertSame([], $this->temporaryDirectories($parent));
    }

    public function testOpenAfterAnExceptionStartsANewExport(): void
    {
        $parent = $this->createTemporaryDirectory();

        $writer = $this->createWriter($this->filename, true, true, $parent);
        $writer->open();
        $writer->write(['name' => 'alice']);

        try {
            $writer->write(['name' => new \stdClass()]);
            static::fail('An object must be rejected.');
        } catch (InvalidDataFormatException) {
        }

        $writer->open();
        static::assertCount(1, $this->temporaryDirectories($parent));
        $writer->write(['sku' => 'p1']);
        $writer->close();

        static::assertSame([], $this->temporaryDirectories($parent));
        static::assertSame([['sku'], ['p1']], $this->load()->toArray(null, false, false));
    }

    public function testIncompleteCopyToTheTargetFails(): void
    {
        $parent = $this->createTemporaryDirectory();
        ShortWriteStream::register(100);

        try {
            $target = ShortWriteStream::PROTOCOL.'://export';
            $writer = $this->createWriter($target, true, true, $parent);
            $writer->open();
            $writer->write(['name' => 'alice']);

            try {
                $writer->close();
                static::fail('A target that takes only a part of the file must fail.');
            } catch (RuntimeException $exception) {
                static::assertSame(\sprintf('The %s export was not written completely to "%s".', strtoupper($this->format()), $target), $exception->getMessage());
            }

            static::assertSame(100, ShortWriteStream::$written);
            static::assertSame([], $this->temporaryDirectories($parent));
        } finally {
            ShortWriteStream::unregister();
        }
    }

    public function testTargetThatCannotBeOpenedFails(): void
    {
        $parent = $this->createTemporaryDirectory();
        $target = $parent.'/missing/export.'.$this->format();

        $writer = $this->createWriter($target, true, true, $parent);
        $writer->open();
        $writer->write(['name' => 'alice']);

        try {
            $writer->close();
            static::fail('A target that cannot be opened must fail.');
        } catch (RuntimeException $exception) {
            static::assertSame(\sprintf('The file "%s" cannot be opened for writing.', $target), $exception->getMessage());
        }

        static::assertSame([], $this->temporaryDirectories($parent));
    }

    public function testTemporaryDirectoryThatCannotBeCreatedFails(): void
    {
        $parent = $this->createTemporaryDirectory().'/missing';
        $writer = $this->createWriter($this->filename, true, true, $parent);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches(\sprintf('{^The temporary directory "%s/vivace-exporter-[0-9a-f]{16}" of the %s export cannot be created\.$}', preg_quote($parent), strtoupper($this->format())));

        $writer->open();
    }

    public function testOutputStream(): void
    {
        ob_start();

        try {
            $this->export($this->createWriter('php://output'), [['name' => 'alice']]);
        } finally {
            $output = (string) ob_get_clean();
        }

        // a zip archive
        static::assertStringStartsWith("PK\x03\x04", $output);
    }

    abstract protected function createWriter(string $filename, bool $showHeaders = true, bool $showFilters = true, ?string $temporaryDirectory = null): AbstractOpenSpoutWriter;

    /**
     * The temporary directories of the writers in a directory.
     *
     * @return list<string>
     */
    private function temporaryDirectories(string $parent): array
    {
        $directories = glob($parent.'/vivace-exporter-*', \GLOB_ONLYDIR);

        return false === $directories ? [] : $directories;
    }

    private function createTemporaryDirectory(): string
    {
        $this->temporaryDirectory = sys_get_temp_dir().'/vivace_exporter_temporary_'.bin2hex(random_bytes(4));
        mkdir($this->temporaryDirectory);

        return $this->temporaryDirectory;
    }
}
