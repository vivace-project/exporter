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

namespace Vivace\Exporter\Tests\Bridge\Symfony;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Vivace\Exporter\Bridge\Symfony\DependencyInjection\VivaceExporterExtension;
use Vivace\Exporter\Bridge\Symfony\VivaceExporterBundle;
use Vivace\Exporter\ExporterInterface;
use Vivace\Exporter\Tests\Writer\OpenSpoutWriterTestCase;
use Vivace\Exporter\Writer\PhpSpreadsheetOdsWriter;

/**
 * Uses the compiled container of the bundle, the writers are shared services there.
 */
final class ExporterIntegrationTest extends TestCase
{
    #[DataProvider('provideExporterServiceCanBeUsedForSeveralExportsCases')]
    public function testExporterServiceCanBeUsedForSeveralExports(string $format): void
    {
        $exporter = $this->createContainer()->get('vivace.exporter.exporter');
        static::assertInstanceOf(ExporterInterface::class, $exporter);

        $first = $this->export($exporter, $format);
        $second = $this->export($exporter, $format);

        static::assertNotSame('', $first);
        static::assertSame($first, $second);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function provideExporterServiceCanBeUsedForSeveralExportsCases(): iterable
    {
        yield ['csv'];
        yield ['json'];
        yield ['xls'];
        yield ['xml'];
    }

    /**
     * The files of the spreadsheet writers contain the time they were written, so the cells are compared.
     *
     * @param array<string, mixed> $config
     */
    #[DataProvider('provideSpreadsheetFormatCanBeUsedForSeveralExportsCases')]
    public function testSpreadsheetFormatCanBeUsedForSeveralExports(string $format, array $config, string $mimeType): void
    {
        $exporter = $this->createContainer($config)->get('vivace.exporter.exporter');
        static::assertInstanceOf(ExporterInterface::class, $exporter);

        $source = new \ArrayIterator([['id' => 1, 'name' => 'foo']]);
        static::assertSame($mimeType, $exporter->getResponse($format, 'export.'.$format, $source)->headers->get('Content-Type'));

        $first = $this->cells($this->export($exporter, $format), $format);
        $second = $this->cells($this->export($exporter, $format), $format);

        static::assertSame([['id', 'name'], [1, 'foo'], [2, 'bar']], $first);
        static::assertSame($first, $second);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, string}>
     */
    public static function provideSpreadsheetFormatCanBeUsedForSeveralExportsCases(): iterable
    {
        $xlsx = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        $ods = 'application/vnd.oasis.opendocument.spreadsheet';

        yield 'xlsx' => ['xlsx', [], $xlsx];

        if (OpenSpoutWriterTestCase::isOpenSpoutInstalled()) {
            yield 'xlsx with openspout' => ['xlsx', ['writers' => ['xlsx' => ['engine' => 'openspout']]], $xlsx];
        }

        if (OpenSpoutWriterTestCase::isOpenSpoutInstalled() || PhpSpreadsheetOdsWriter::isPhpSpreadsheetSupported()) {
            yield 'ods' => ['ods', ['exporter' => ['default_writers' => ['ods']]], $ods];
        }

        if (PhpSpreadsheetOdsWriter::isPhpSpreadsheetSupported()) {
            yield 'ods with phpspreadsheet' => ['ods', ['exporter' => ['default_writers' => ['ods']], 'writers' => ['ods' => ['engine' => 'phpspreadsheet']]], $ods];
        }
    }

    public function testOdsIsNotAFormatByDefault(): void
    {
        $exporter = $this->createContainer()->get('vivace.exporter.exporter');
        static::assertInstanceOf(ExporterInterface::class, $exporter);

        static::assertSame(['csv', 'json', 'xls', 'xml', 'xlsx'], $exporter->getAvailableFormats());
    }

    /**
     * @param array<string, mixed> $config
     */
    private function createContainer(array $config = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new VivaceExporterExtension());
        $container->loadFromExtension('vivace_exporter', $config);
        (new VivaceExporterBundle())->build($container);
        $container->compile();

        return $container;
    }

    private function export(ExporterInterface $exporter, string $format): string
    {
        $source = new \ArrayIterator([
            ['id' => 1, 'name' => 'foo'],
            ['id' => 2, 'name' => 'bar'],
        ]);

        ob_start();
        $exporter->getResponse($format, 'export.'.$format, $source)->sendContent();

        return (string) ob_get_clean();
    }

    /**
     * @return array<array<mixed>>
     */
    private function cells(string $content, string $format): array
    {
        $file = tempnam(sys_get_temp_dir(), 'vivace_exporter_integration_');
        static::assertIsString($file);

        try {
            file_put_contents($file, $content);

            return IOFactory::createReader(ucfirst($format))->load($file)->getActiveSheet()->toArray(null, true, false);
        } finally {
            unlink($file);
        }
    }
}
