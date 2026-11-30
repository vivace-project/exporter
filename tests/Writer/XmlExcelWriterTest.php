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

namespace Vivace\Exporter\Tests\Writer;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\TestCase;
use Vivace\Exporter\Writer\XmlExcelWriter;

final class XmlExcelWriterTest extends TestCase
{
    private string $filename;

    protected function setUp(): void
    {
        $this->filename = 'foobar.csv';

        if (is_file($this->filename)) {
            unlink($this->filename);
        }
    }

    protected function tearDown(): void
    {
        unlink($this->filename);
    }

    public function testWriter(): void
    {
        $writer = new XmlExcelWriter($this->filename, false);
        $writer->open();

        $writer->write(['firstname' => ' john', 'lastname' => 'doe &', 'extra' => 'é']);
        $writer->close();

        $expected = '<Row><Cell><Data ss:Type="String"> john</Data></Cell><Cell><Data ss:Type="String">doe &amp;</Data></Cell><Cell><Data ss:Type="String">é</Data></Cell></Row>';

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertStringContainsString($expected, $content);
    }

    public function testWithHeaders(): void
    {
        $writer = new XmlExcelWriter($this->filename, true);
        $writer->open();

        $writer->write(['name' => 'john', 'surname' => 'doe ', 'year' => '2001']);

        $writer->close();

        $expected = '<Row><Cell><Data ss:Type="String">name</Data></Cell><Cell><Data ss:Type="String">surname</Data></Cell><Cell><Data ss:Type="String">year</Data></Cell></Row>';
        $expected .= '<Row><Cell><Data ss:Type="String">john</Data></Cell><Cell><Data ss:Type="String">doe </Data></Cell><Cell><Data ss:Type="Number">2001</Data></Cell></Row';

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertStringContainsString($expected, $content);
    }

    public function testForceTypes(): void
    {
        // force all cells to have Number type
        $writer = new XmlExcelWriter($this->filename, false, 'Number');
        $writer->open();

        $writer->write(['name' => 'john', 'surname' => 'doe ', 'year' => '2001']);

        $writer->close();

        $expected = '<Row><Cell><Data ss:Type="Number">john</Data></Cell><Cell><Data ss:Type="Number">doe </Data></Cell><Cell><Data ss:Type="Number">2001</Data></Cell></Row>';

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertStringContainsString($expected, $content);
    }

    public function testForceTypesWithHeaders(): void
    {
        // force all cells to have Number type
        $writer = new XmlExcelWriter($this->filename, true, 'Number');
        $writer->open();

        $writer->write(['name' => 'john', 'surname' => 'doe ', 'year' => '2001']);

        $writer->close();

        $expected = '<Row><Cell><Data ss:Type="String">name</Data></Cell><Cell><Data ss:Type="String">surname</Data></Cell><Cell><Data ss:Type="String">year</Data></Cell></Row>';
        $expected .= '<Row><Cell><Data ss:Type="Number">john</Data></Cell><Cell><Data ss:Type="Number">doe </Data></Cell><Cell><Data ss:Type="Number">2001</Data></Cell></Row>';

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertStringContainsString($expected, $content);
    }

    public function testSpecificTypes(): void
    {
        // define type for specific cell
        $writer = new XmlExcelWriter($this->filename, false, ['year' => 'String', 'surname' => 'Number']);
        $writer->open();

        $writer->write(['name' => 'john', 'surname' => 'doe ', 'year' => '2001']);

        $writer->close();

        $expected = '<Row><Cell><Data ss:Type="String">john</Data></Cell><Cell><Data ss:Type="Number">doe </Data></Cell><Cell><Data ss:Type="String">2001</Data></Cell></Row>';

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertStringContainsString($expected, $content);
    }

    public function testScalarValues(): void
    {
        $writer = new XmlExcelWriter($this->filename, false);
        $writer->open();

        $writer->write(['id' => 1, 'price' => 9.5, 'active' => true, 'deleted' => false, 'note' => null]);
        $writer->close();

        $expected = '<Row><Cell><Data ss:Type="Number">1</Data></Cell><Cell><Data ss:Type="Number">9.5</Data></Cell>'
            .'<Cell><Data ss:Type="Boolean">1</Data></Cell><Cell><Data ss:Type="Boolean">0</Data></Cell>'
            .'<Cell><Data ss:Type="String"></Data></Cell></Row>';

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertStringContainsString($expected, $content);
    }

    public function testHeadersOfAList(): void
    {
        $writer = new XmlExcelWriter($this->filename, true);
        $writer->open();

        $writer->write(['john', 'doe']);
        $writer->close();

        $expected = '<Row><Cell><Data ss:Type="String">0</Data></Cell><Cell><Data ss:Type="String">1</Data></Cell></Row>';
        $expected .= '<Row><Cell><Data ss:Type="String">john</Data></Cell><Cell><Data ss:Type="String">doe</Data></Cell></Row>';

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertStringContainsString($expected, $content);
    }

    public function testNullValueOfAColumnWithAGivenType(): void
    {
        $writer = new XmlExcelWriter($this->filename, true, ['price' => 'Number']);
        $writer->open();

        $writer->write(['name' => 'free', 'price' => null]);
        $writer->write(['name' => 'paid', 'price' => 9.5]);
        $writer->close();

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertStringContainsString('<Row><Cell><Data ss:Type="String">free</Data></Cell><Cell/></Row>', $content);

        static::assertSame(
            [['name', 'price'], ['free', null], ['paid', 9.5]],
            IOFactory::createReader('Xml')->load($this->filename)->getActiveSheet()->toArray(null, true, false)
        );
    }
}
