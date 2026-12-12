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

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractExtensionTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Vivace\Exporter\Bridge\Symfony\DependencyInjection\SpreadsheetEngines;
use Vivace\Exporter\Bridge\Symfony\DependencyInjection\VivaceExporterExtension;
use Vivace\Exporter\Writer\OpenSpoutOdsWriter;
use Vivace\Exporter\Writer\OpenSpoutXlsxWriter;
use Vivace\Exporter\Writer\PhpSpreadsheetOdsWriter;
use Vivace\Exporter\Writer\XlsxWriter;

final class VivaceExporterExtensionTest extends AbstractExtensionTestCase
{
    public function testExporterServiceIsPresent(): void
    {
        $this->load();
        $this->assertContainerBuilderHasService('vivace.exporter.exporter');
    }

    public function testServiceParametersArePresent(): void
    {
        $this->load();
        foreach ([
            'vivace.exporter.writer.csv.filename',
            'vivace.exporter.writer.csv.delimiter',
            'vivace.exporter.writer.csv.enclosure',
            'vivace.exporter.writer.csv.escape',
            'vivace.exporter.writer.csv.show_headers',
            'vivace.exporter.writer.csv.with_bom',
            'vivace.exporter.writer.json.filename',
            'vivace.exporter.writer.xls.filename',
            'vivace.exporter.writer.xls.show_headers',
            'vivace.exporter.writer.xlsx.engine',
            'vivace.exporter.writer.xlsx.filename',
            'vivace.exporter.writer.xlsx.show_headers',
            'vivace.exporter.writer.xlsx.show_filters',
            'vivace.exporter.writer.xlsx.temporary_directory',
            'vivace.exporter.writer.ods.engine',
            'vivace.exporter.writer.ods.show_headers',
            'vivace.exporter.writer.ods.show_filters',
            'vivace.exporter.writer.ods.temporary_directory',
            'vivace.exporter.writer.xml.filename',
            'vivace.exporter.writer.xml.main_element',
            'vivace.exporter.writer.xml.child_element',
        ] as $parameter) {
            $this->assertContainerBuilderHasParameter($parameter);
        }
    }

    /**
     * @param array<string, mixed> $config
     * @param class-string         $xlsx
     * @param class-string         $ods
     */
    #[DataProvider('provideSpreadsheetWritersHaveTheClassOfTheirEngineCases')]
    public function testSpreadsheetWritersHaveTheClassOfTheirEngine(array $config, string $xlsx, string $ods): void
    {
        $this->load($config);

        $this->assertContainerBuilderHasService('vivace.exporter.writer.xlsx', $xlsx);
        $this->assertContainerBuilderHasService('vivace.exporter.writer.ods', $ods);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, class-string, class-string}>
     */
    public static function provideSpreadsheetWritersHaveTheClassOfTheirEngineCases(): iterable
    {
        yield 'auto' => [[], XlsxWriter::class, OpenSpoutOdsWriter::class];
        yield 'openspout' => [
            ['writers' => ['xlsx' => ['engine' => 'openspout'], 'ods' => ['engine' => 'openspout']]],
            OpenSpoutXlsxWriter::class,
            OpenSpoutOdsWriter::class,
        ];
        yield 'phpspreadsheet' => [
            ['writers' => ['xlsx' => ['engine' => 'phpspreadsheet'], 'ods' => ['engine' => 'phpspreadsheet']]],
            XlsxWriter::class,
            PhpSpreadsheetOdsWriter::class,
        ];
    }

    public function testArgumentsOfTheWriters(): void
    {
        $this->load(['writers' => ['xlsx' => ['engine' => 'openspout']]]);

        $this->assertContainerBuilderHasService('vivace.exporter.writer.xlsx', OpenSpoutXlsxWriter::class);
        foreach ([
            '%vivace.exporter.writer.xlsx.filename%',
            '%vivace.exporter.writer.xlsx.show_headers%',
            '%vivace.exporter.writer.xlsx.show_filters%',
            '%vivace.exporter.writer.xlsx.temporary_directory%',
        ] as $index => $argument) {
            $this->assertContainerBuilderHasServiceDefinitionWithArgument('vivace.exporter.writer.xlsx', $index, $argument);
        }

        // ods has no filename option
        $this->assertContainerBuilderHasServiceDefinitionWithArgument('vivace.exporter.writer.ods', 0, 'php://output');
        $this->assertContainerBuilderHasServiceDefinitionWithArgument('vivace.exporter.writer.ods', 3, '%vivace.exporter.writer.ods.temporary_directory%');
    }

    public function testPhpSpreadsheetWritersHaveNoTemporaryDirectory(): void
    {
        $this->load(['writers' => ['ods' => ['engine' => 'phpspreadsheet']]]);

        static::assertCount(3, $this->container->getDefinition('vivace.exporter.writer.xlsx')->getArguments());
        static::assertCount(3, $this->container->getDefinition('vivace.exporter.writer.ods')->getArguments());
    }

    public function testOnlyOpenSpout(): void
    {
        $this->container->registerExtension(new VivaceExporterExtension(new SpreadsheetEngines(false, true, false)));
        $this->load();

        $this->assertContainerBuilderHasService('vivace.exporter.writer.xlsx', OpenSpoutXlsxWriter::class);
        $this->assertContainerBuilderHasServiceDefinitionWithTag('vivace.exporter.writer.xlsx', 'vivace.exporter.writer');
        $this->assertContainerBuilderHasService('vivace.exporter.writer.ods', OpenSpoutOdsWriter::class);
    }

    public function testOnlyPhpSpreadsheet(): void
    {
        $this->container->registerExtension(new VivaceExporterExtension(new SpreadsheetEngines(true, false, true)));
        $this->load();

        $this->assertContainerBuilderHasService('vivace.exporter.writer.xlsx', XlsxWriter::class);
        $this->assertContainerBuilderHasService('vivace.exporter.writer.ods', PhpSpreadsheetOdsWriter::class);
    }

    public function testOnlyPhpSpreadsheetBefore510HasNoOdsWriter(): void
    {
        $this->container->registerExtension(new VivaceExporterExtension(new SpreadsheetEngines(true, false, false)));
        $this->load();

        $this->assertContainerBuilderHasService('vivace.exporter.writer.xlsx', XlsxWriter::class);
        $this->assertContainerBuilderNotHasService('vivace.exporter.writer.ods');
    }

    public function testNoSpreadsheetLibrary(): void
    {
        $this->container->registerExtension(new VivaceExporterExtension(new SpreadsheetEngines(false, false, false)));
        $this->load();

        $this->assertContainerBuilderNotHasService('vivace.exporter.writer.xlsx');
        $this->assertContainerBuilderNotHasService('vivace.exporter.writer.ods');
        $this->assertContainerBuilderHasServiceDefinitionWithTag('vivace.exporter.writer.csv', 'vivace.exporter.writer');
    }

    public function testOdsIsNotOfferedByDefault(): void
    {
        $this->load();

        static::assertFalse($this->container->getDefinition('vivace.exporter.writer.ods')->hasTag('vivace.exporter.writer'));
        $this->assertContainerBuilderHasServiceDefinitionWithTag('vivace.exporter.writer.xlsx', 'vivace.exporter.writer');
    }

    public function testOdsIsOfferedOnRequest(): void
    {
        $this->load(['exporter' => ['default_writers' => ['csv', 'ods']]]);

        $this->assertContainerBuilderHasServiceDefinitionWithTag('vivace.exporter.writer.ods', 'vivace.exporter.writer');
        static::assertFalse($this->container->getDefinition('vivace.exporter.writer.xlsx')->hasTag('vivace.exporter.writer'));
    }

    protected function getContainerExtensions(): array
    {
        return [
            // both libraries, whatever this installation has; the tests of other installations register their own
            new VivaceExporterExtension(new SpreadsheetEngines(true, true, true)),
        ];
    }
}
