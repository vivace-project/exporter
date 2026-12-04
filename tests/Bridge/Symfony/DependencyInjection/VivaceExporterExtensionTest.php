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
use Vivace\Exporter\Bridge\Symfony\DependencyInjection\VivaceExporterExtension;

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
            'vivace.exporter.writer.xlsx.filename',
            'vivace.exporter.writer.xlsx.show_headers',
            'vivace.exporter.writer.xlsx.show_filters',
            'vivace.exporter.writer.xml.filename',
            'vivace.exporter.writer.xml.main_element',
            'vivace.exporter.writer.xml.child_element',
        ] as $parameter) {
            $this->assertContainerBuilderHasParameter($parameter);
        }
    }

    protected function getContainerExtensions(): array
    {
        return [
            new VivaceExporterExtension(),
        ];
    }
}
