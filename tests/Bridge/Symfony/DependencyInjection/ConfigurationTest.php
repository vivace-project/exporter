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

namespace Vivace\Exporter\Tests\Bridge\Symfony\DependencyInjection;

use Matthias\SymfonyConfigTest\PhpUnit\ConfigurationTestCaseTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;
use Vivace\Exporter\Bridge\Symfony\DependencyInjection\Configuration;
use Vivace\Exporter\Bridge\Symfony\DependencyInjection\SpreadsheetEngines;

final class ConfigurationTest extends TestCase
{
    use ConfigurationTestCaseTrait;

    private SpreadsheetEngines $engines;

    protected function setUp(): void
    {
        $this->engines = new SpreadsheetEngines(true, true, true);
    }

    public function getConfiguration(): Configuration
    {
        return new Configuration($this->engines);
    }

    public function testDefault(): void
    {
        $this->assertProcessedConfigurationEquals([
            [],
        ], [
            'exporter' => ['default_writers' => [
                'csv', 'json', 'xls', 'xml', 'xlsx',
            ]],
            'writers' => [
                'csv' => [
                    'filename' => 'php://output',
                    'delimiter' => ',',
                    'enclosure' => '"',
                    'escape' => '\\',
                    'show_headers' => true,
                    'with_bom' => false,
                ],
                'json' => [
                    'filename' => 'php://output',
                ],
                'xls' => [
                    'filename' => 'php://output',
                    'show_headers' => true,
                ],
                'xlsx' => [
                    'engine' => 'auto',
                    'filename' => 'php://output',
                    'show_headers' => true,
                    'show_filters' => true,
                    'temporary_directory' => null,
                ],
                'ods' => [
                    'engine' => 'auto',
                    'show_headers' => true,
                    'show_filters' => true,
                    'temporary_directory' => null,
                ],
                'xml' => [
                    'filename' => 'php://output',
                    'show_headers' => true,
                    'main_element' => 'datas',
                    'child_element' => 'data',
                ],
            ],
        ]);
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideXlsxIsADefaultWriterWithEitherLibraryCases')]
    public function testXlsxIsADefaultWriterWithEitherLibrary(bool $phpSpreadsheet, bool $openSpout, array $expected): void
    {
        $this->engines = new SpreadsheetEngines($phpSpreadsheet, $openSpout, $phpSpreadsheet);

        $this->assertProcessedConfigurationEquals([[]], ['exporter' => ['default_writers' => $expected]], 'exporter.default_writers');
    }

    /**
     * @return iterable<string, array{bool, bool, list<string>}>
     */
    public static function provideXlsxIsADefaultWriterWithEitherLibraryCases(): iterable
    {
        yield 'only PhpSpreadsheet' => [true, false, ['csv', 'json', 'xls', 'xml', 'xlsx']];
        yield 'only OpenSpout' => [false, true, ['csv', 'json', 'xls', 'xml', 'xlsx']];
        yield 'none' => [false, false, ['csv', 'json', 'xls', 'xml']];
    }

    public function testOdsIsADefaultWriterOnRequest(): void
    {
        $this->assertProcessedConfigurationEquals([
            ['exporter' => ['default_writers' => ['csv', 'ods', 'xlsx']]],
        ], [
            'exporter' => ['default_writers' => ['csv', 'ods', 'xlsx']],
        ], 'exporter.default_writers');
    }

    #[DataProvider('provideSpreadsheetFormatWithoutLibraryIsRejectedCases')]
    public function testSpreadsheetFormatWithoutLibraryIsRejected(string $format, bool $phpSpreadsheet, string $message): void
    {
        $this->engines = new SpreadsheetEngines($phpSpreadsheet, false, false);

        $this->assertConfigurationIsInvalid([
            ['exporter' => ['default_writers' => ['csv', $format]]],
        ], $message);
    }

    /**
     * @return iterable<string, array{string, bool, string}>
     */
    public static function provideSpreadsheetFormatWithoutLibraryIsRejectedCases(): iterable
    {
        yield 'xlsx' => ['xlsx', false, 'The "xlsx" writer needs "phpoffice/phpspreadsheet" or "openspout/openspout" with the "zip" extension of PHP, install one of them or remove "xlsx" from the default writers ["csv","xlsx"].'];
        yield 'ods' => ['ods', false, 'The "ods" writer needs "openspout/openspout" with the "zip" extension of PHP or "phpoffice/phpspreadsheet" 5.10 or later, install one of them or remove "ods" from the default writers ["csv","ods"].'];
        yield 'ods with PhpSpreadsheet before 5.10' => ['ods', true, 'The "ods" writer needs "openspout/openspout" with the "zip" extension of PHP or "phpoffice/phpspreadsheet" 5.10 or later, install one of them or remove "ods" from the default writers ["csv","ods"].'];
    }

    #[DataProvider('provideEngineCases')]
    public function testEngine(string $format, string $engine): void
    {
        $this->assertProcessedConfigurationEquals([
            ['writers' => [$format => ['engine' => $engine]]],
        ], [
            'writers' => [$format => ['engine' => $engine]],
        ], 'writers.'.$format.'.engine');
    }

    /**
     * @return iterable<array{string, string}>
     */
    public static function provideEngineCases(): iterable
    {
        foreach (['xlsx', 'ods'] as $format) {
            foreach (['auto', 'phpspreadsheet', 'openspout'] as $engine) {
                yield [$format, $engine];
            }
        }
    }

    public function testUnknownEngineIsRejected(): void
    {
        $this->assertConfigurationIsInvalid([
            ['writers' => ['xlsx' => ['engine' => 'spout']]],
        ], 'The value "spout" is not allowed for path "vivace_exporter.writers.xlsx.engine"');
    }

    #[DataProvider('provideEngineWithoutLibraryIsRejectedCases')]
    public function testEngineWithoutLibraryIsRejected(string $format, string $engine, bool $phpSpreadsheet, bool $openSpout, string $message): void
    {
        $this->engines = new SpreadsheetEngines($phpSpreadsheet, $openSpout, false);

        $this->assertConfigurationIsInvalid([
            ['writers' => [$format => ['engine' => $engine]]],
        ], $message);
    }

    /**
     * @return iterable<array{string, string, bool, bool, string}>
     */
    public static function provideEngineWithoutLibraryIsRejectedCases(): iterable
    {
        yield ['xlsx', 'openspout', true, false, 'The "openspout" engine of the "xlsx" writer needs the "openspout/openspout" package and the "zip" extension of PHP.'];
        yield ['ods', 'openspout', true, false, 'The "openspout" engine of the "ods" writer needs the "openspout/openspout" package and the "zip" extension of PHP.'];
        yield ['xlsx', 'phpspreadsheet', false, true, 'The "phpspreadsheet" engine of the "xlsx" writer needs the "phpoffice/phpspreadsheet" package.'];
        yield ['ods', 'phpspreadsheet', false, true, 'The "phpspreadsheet" engine of the "ods" writer needs the "phpoffice/phpspreadsheet" package in version 5.10 or later.'];
        // PhpSpreadsheet before 5.10 writes dates to ODS as numbers
        yield ['ods', 'phpspreadsheet', true, true, 'The "phpspreadsheet" engine of the "ods" writer needs the "phpoffice/phpspreadsheet" package in version 5.10 or later.'];
    }

    public function testAutoEngineWithoutLibraryIsValid(): void
    {
        $this->engines = new SpreadsheetEngines(false, false, false);

        $this->assertConfigurationIsValid([['writers' => ['xlsx' => ['engine' => 'auto'], 'ods' => []]]]);
    }

    #[DataProvider('provideTemporaryDirectoryCases')]
    public function testTemporaryDirectory(string $format): void
    {
        $this->assertProcessedConfigurationEquals([
            ['writers' => [$format => ['temporary_directory' => '/var/tmp/exports']]],
        ], [
            'writers' => [$format => ['temporary_directory' => '/var/tmp/exports']],
        ], 'writers.'.$format.'.temporary_directory');
    }

    /**
     * @return iterable<array{string}>
     */
    public static function provideTemporaryDirectoryCases(): iterable
    {
        yield ['xlsx'];
        yield ['ods'];
    }

    public function testEmptyTemporaryDirectoryIsRejected(): void
    {
        $this->assertConfigurationIsInvalid([
            ['writers' => ['ods' => ['temporary_directory' => '']]],
        ], 'The temporary directory must be a path or null, "" given.');
    }

    public function testOdsHasNoFilename(): void
    {
        $this->assertConfigurationIsInvalid([
            ['writers' => ['ods' => ['filename' => '/tmp/export.ods']]],
        ], 'Unrecognized option "filename" under "vivace_exporter.writers.ods"');
    }

    public function testEmptyCsvEscapeIsAllowed(): void
    {
        $this->assertProcessedConfigurationEquals([
            ['writers' => ['csv' => ['escape' => '']]],
        ], [
            'writers' => ['csv' => ['escape' => '']],
        ], 'writers.csv.escape');
    }

    #[DataProvider('provideInvalidCsvCharacterIsRejectedCases')]
    public function testInvalidCsvCharacterIsRejected(string $option, string $value): void
    {
        $this->assertConfigurationIsInvalid([
            ['writers' => ['csv' => [$option => $value]]],
        ], \sprintf('Invalid configuration for path "vivace_exporter.writers.csv.%s"', $option));
    }

    /**
     * @return iterable<array{string, string}>
     */
    public static function provideInvalidCsvCharacterIsRejectedCases(): iterable
    {
        yield ['delimiter', ';;'];
        yield ['delimiter', ''];
        yield ['enclosure', ''];
        yield ['escape', '\\\\'];
    }

    public function testDefaultWritersOfALaterFileReplaceTheEarlierOnes(): void
    {
        $this->assertProcessedConfigurationEquals([
            ['exporter' => ['default_writers' => ['csv', 'json']]],
            ['exporter' => ['default_writers' => ['xml']]],
        ], [
            'exporter' => ['default_writers' => ['xml']],
        ], 'exporter.default_writers');
    }

    public function testUnknownDefaultWriterIsRejected(): void
    {
        $this->assertConfigurationIsInvalid([
            ['exporter' => ['default_writers' => ['csv', 'pdf']]],
        ], 'The value "pdf" is not allowed for path "vivace_exporter.exporter.default_writers.1"');
    }

    /**
     * NEXT_MAJOR: Remove this test.
     */
    #[IgnoreDeprecations]
    public function testXmlShowHeadersIsDeprecated(): void
    {
        $this->expectUserDeprecationMessage('Since vivace-project/exporter 1.1: The "show_headers" option of "vivace_exporter.writers.xml" is deprecated and has no effect, the XML writer always uses the column names. Remove it.');

        $this->processConfiguration([['writers' => ['xml' => ['show_headers' => false]]]]);
    }

    /**
     * NEXT_MAJOR: Remove this test.
     */
    #[IgnoreDeprecations]
    public function testFilenameIsDeprecated(): void
    {
        $this->expectUserDeprecationMessage('Since vivace-project/exporter 1.1: The "filename" option of "vivace_exporter.writers.csv" is deprecated and will be removed in 2.0. The exporter service streams the export into the HTTP response, which only works with the default "php://output". A path to a file breaks the exporter service from the second request on. Remove the option.');

        $this->processConfiguration([['writers' => ['csv' => ['filename' => '/tmp/export.csv']]]]);
    }

    public function testDefaultConfigurationIsNotDeprecated(): void
    {
        $deprecations = [];
        set_error_handler(static function (int $type, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_USER_DEPRECATED);

        try {
            $this->processConfiguration([['writers' => ['csv' => ['delimiter' => ';'], 'xml' => ['main_element' => 'items']]]]);
        } finally {
            restore_error_handler();
        }

        static::assertSame([], $deprecations);
    }

    /**
     * @param array<mixed> $configs
     */
    private function processConfiguration(array $configs): void
    {
        (new Processor())->processConfiguration($this->getConfiguration(), $configs);
    }
}
