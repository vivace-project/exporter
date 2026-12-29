<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Tests\Bridge\Symfony\DependencyInjection;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vivace\Exporter\Bridge\Symfony\DependencyInjection\SpreadsheetEngines;
use Vivace\Exporter\Tests\Writer\OpenSpoutWriterTestCase;
use Vivace\Exporter\Writer\OpenSpoutOdsWriter;
use Vivace\Exporter\Writer\OpenSpoutXlsxWriter;
use Vivace\Exporter\Writer\PhpSpreadsheetOdsWriter;
use Vivace\Exporter\Writer\XlsxWriter;

final class SpreadsheetEnginesTest extends TestCase
{
    /**
     * @param array{string|null, string|null} $expected the engine of xlsx and of ods
     */
    #[DataProvider('provideAutoChoosesTheInstalledLibraryCases')]
    public function testAutoChoosesTheInstalledLibrary(bool $phpSpreadsheet, bool $openSpout, bool $phpSpreadsheetOds, array $expected): void
    {
        $engines = new SpreadsheetEngines($phpSpreadsheet, $openSpout, $phpSpreadsheetOds);

        static::assertSame($expected, [$engines->resolve('xlsx', 'auto'), $engines->resolve('ods', 'auto')]);
        static::assertSame([null !== $expected[0], null !== $expected[1]], [$engines->isAvailable('xlsx', 'auto'), $engines->isAvailable('ods', 'auto')]);
    }

    /**
     * @return iterable<string, array{bool, bool, bool, array{string|null, string|null}}>
     */
    public static function provideAutoChoosesTheInstalledLibraryCases(): iterable
    {
        yield 'only PhpSpreadsheet' => [true, false, true, ['phpspreadsheet', 'phpspreadsheet']];
        yield 'only PhpSpreadsheet before 5.10' => [true, false, false, ['phpspreadsheet', null]];
        yield 'only OpenSpout' => [false, true, false, ['openspout', 'openspout']];
        // xlsx as before OpenSpout, ods with less memory
        yield 'both' => [true, true, true, ['phpspreadsheet', 'openspout']];
        yield 'both with PhpSpreadsheet before 5.10' => [true, true, false, ['phpspreadsheet', 'openspout']];
        yield 'none' => [false, false, false, [null, null]];
    }

    /**
     * @param array{string|null, string|null} $expected the engine of xlsx and of ods
     */
    #[DataProvider('provideConfiguredEngineIsUsedIfItIsInstalledCases')]
    public function testConfiguredEngineIsUsedIfItIsInstalled(bool $phpSpreadsheet, bool $openSpout, bool $phpSpreadsheetOds, string $engine, array $expected): void
    {
        $engines = new SpreadsheetEngines($phpSpreadsheet, $openSpout, $phpSpreadsheetOds);

        static::assertSame($expected, [$engines->resolve('xlsx', $engine), $engines->resolve('ods', $engine)]);
        static::assertSame([null !== $expected[0], null !== $expected[1]], [$engines->isAvailable('xlsx', $engine), $engines->isAvailable('ods', $engine)]);
    }

    /**
     * @return iterable<array{bool, bool, bool, string, array{string|null, string|null}}>
     */
    public static function provideConfiguredEngineIsUsedIfItIsInstalledCases(): iterable
    {
        yield [true, true, true, 'phpspreadsheet', ['phpspreadsheet', 'phpspreadsheet']];
        yield [true, true, true, 'openspout', ['openspout', 'openspout']];
        yield [false, true, false, 'openspout', ['openspout', 'openspout']];
        yield [true, false, true, 'phpspreadsheet', ['phpspreadsheet', 'phpspreadsheet']];
        // ods needs PhpSpreadsheet 5.10 or later
        yield [true, true, false, 'phpspreadsheet', ['phpspreadsheet', null]];
        yield [false, true, false, 'phpspreadsheet', [null, null]];
        yield [true, false, true, 'openspout', [null, null]];
    }

    public function testWriterClass(): void
    {
        static::assertSame(XlsxWriter::class, SpreadsheetEngines::writerClass('xlsx', 'phpspreadsheet'));
        static::assertSame(OpenSpoutXlsxWriter::class, SpreadsheetEngines::writerClass('xlsx', 'openspout'));
        static::assertSame(PhpSpreadsheetOdsWriter::class, SpreadsheetEngines::writerClass('ods', 'phpspreadsheet'));
        static::assertSame(OpenSpoutOdsWriter::class, SpreadsheetEngines::writerClass('ods', 'openspout'));
    }

    public function testInstalledLibraries(): void
    {
        // both are development requirements, but the tests on PHP 8.2 run without OpenSpout
        static::assertTrue(SpreadsheetEngines::installed()->isAvailable('xlsx', 'phpspreadsheet'));
        static::assertSame(OpenSpoutWriterTestCase::isOpenSpoutInstalled(), SpreadsheetEngines::installed()->isAvailable('xlsx', 'openspout'));
        static::assertSame(PhpSpreadsheetOdsWriter::isPhpSpreadsheetSupported(), SpreadsheetEngines::installed()->isAvailable('ods', 'phpspreadsheet'));
    }
}
