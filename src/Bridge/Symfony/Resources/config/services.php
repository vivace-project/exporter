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

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Vivace\Exporter\Exporter;
use Vivace\Exporter\ExporterInterface;
use Vivace\Exporter\Writer\CsvWriter;
use Vivace\Exporter\Writer\JsonWriter;
use Vivace\Exporter\Writer\XlsWriter;
use Vivace\Exporter\Writer\XlsxWriter;
use Vivace\Exporter\Writer\XmlWriter;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set('vivace.exporter.writer.csv', CsvWriter::class)
        ->args([
            param('vivace.exporter.writer.csv.filename'),
            param('vivace.exporter.writer.csv.delimiter'),
            param('vivace.exporter.writer.csv.enclosure'),
            param('vivace.exporter.writer.csv.escape'),
            param('vivace.exporter.writer.csv.show_headers'),
            param('vivace.exporter.writer.csv.with_bom'),
        ]);

    $services->set('vivace.exporter.writer.json', JsonWriter::class)
        ->args([
            param('vivace.exporter.writer.json.filename'),
        ]);

    $services->set('vivace.exporter.writer.xls', XlsWriter::class)
        ->args([
            param('vivace.exporter.writer.xls.filename'),
            param('vivace.exporter.writer.xls.show_headers'),
        ]);

    if (class_exists(Spreadsheet::class)) {
        $services->set('vivace.exporter.writer.xlsx', XlsxWriter::class)
            ->args([
                param('vivace.exporter.writer.xlsx.filename'),
                param('vivace.exporter.writer.xlsx.show_headers'),
                param('vivace.exporter.writer.xlsx.show_filters'),
            ]);
    }

    $services->set('vivace.exporter.writer.xml', XmlWriter::class)
        ->args([
            param('vivace.exporter.writer.xml.filename'),
            param('vivace.exporter.writer.xml.main_element'),
            param('vivace.exporter.writer.xml.child_element'),
        ]);

    $services->set('vivace.exporter.exporter', Exporter::class)
        ->public();

    $services->alias(Exporter::class, 'vivace.exporter.exporter');
    $services->alias(ExporterInterface::class, 'vivace.exporter.exporter');
};
