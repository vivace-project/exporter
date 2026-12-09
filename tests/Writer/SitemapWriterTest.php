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

use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\TestCase;
use Vivace\Exporter\Writer\SitemapWriter;

final class SitemapWriterTest extends TestCase
{
    /**
     * @phpstan-var non-empty-string
     */
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir().'/vivace_exporter_test';

        $this->tearDown();

        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        foreach ($this->getFiles() as $file) {
            unlink($file);
        }

        if (is_dir($this->folder)) {
            rmdir($this->folder);
        }
    }

    public function testNonExistentFolder(): void
    {
        $this->expectException(\RuntimeException::class);

        $writer = new SitemapWriter('booo');
        $writer->open();
    }

    public function testSimpleWrite(): void
    {
        $writer = new SitemapWriter($this->folder, baseUrl: 'https://vivace-project.org/sitemaps');
        $writer->open();
        $writer->write([
            'url' => 'https://vivace-project.org/bundle/',
            'lastmod' => '2012-12-26',
            'change' => 'daily',
        ]);
        $writer->close();

        $generatedFiles = $this->getFiles();

        static::assertCount(2, $generatedFiles);

        $generatedFile = file_get_contents($generatedFiles[1]);
        static::assertIsString($generatedFile);

        // this will throw an exception if the xml is invalid
        new \SimpleXMLElement($generatedFile);

        $expected = <<<'XML_WRAP'
            <?xml version="1.0" encoding="UTF-8"?>
            <urlset xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd" xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
                <url><loc>https://vivace-project.org/bundle/</loc><lastmod>2012-12-26</lastmod><changefreq>weekly</changefreq><priority>0.5</priority></url>
            </urlset>
            XML_WRAP;

        static::assertSame(trim($expected), $generatedFile);
    }

    public function testSimpleWriteAdvanced(): void
    {
        $writer = new SitemapWriter($this->folder, 'test', ['image'], false);
        $writer->open();
        $writer->write([
            'url' => 'https://vivace-project.org/bundle/',
            'lastmod' => '2012-12-26',
            'change' => 'daily',
            'type' => 'default',
        ]);
        $writer->write([
            'url' => 'https://vivace-project.org/bundle/',
            'lastmod' => '2012-12-26',
            'change' => 'weekly',
            'type' => 'image',
            'images' => [
                [
                    'url' => 'https://vivace-project.org/uploads/media/default/0001/01/thumb_1_default_small.jpg',
                    'caption' => 'vivace img',
                ],
            ],
        ]);
        $writer->close();

        $generatedFiles = $this->getFiles();

        static::assertCount(1, $generatedFiles);
        static::assertSame($this->folder.'/sitemap_test_00001.xml', $generatedFiles[0]);

        SitemapWriter::generateSitemapIndex($this->folder, 'https://vivace-project.org');

        $generatedFiles = $this->getFiles();

        static::assertCount(2, $generatedFiles);

        $generatedFile = file_get_contents($generatedFiles[1]);
        static::assertIsString($generatedFile);

        // this will throw an exception if the xml is invalid
        new \SimpleXMLElement($generatedFile);

        $expected = <<<'XML_WRAP'
            <?xml version="1.0" encoding="UTF-8"?>
            <urlset xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd" xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
                <url><loc>https://vivace-project.org/bundle/</loc><lastmod>2012-12-26</lastmod><changefreq>weekly</changefreq><priority>0.5</priority></url>
                <url><loc>https://vivace-project.org/bundle/</loc><image:image><image:loc>https://vivace-project.org/uploads/media/default/0001/01/thumb_1_default_small.jpg</image:loc><image:caption>vivace img</image:caption></image:image></url>
            </urlset>
            XML_WRAP;

        static::assertSame(trim($expected), $generatedFile);
    }

    public function testLimitSize(): void
    {
        $writer = new SitemapWriter($this->folder, baseUrl: 'https://vivace-project.org');
        $writer->open();

        for ($i = 0; $i <= SitemapWriter::LIMIT_SIZE / 8196; ++$i) {
            $writer->write([
                'url' => str_repeat('x', 8196),
                'lastmod' => 'now',
                'change' => 'daily',
            ]);
        }
        $writer->close();

        $generatedFiles = $this->getFiles();

        static::assertCount(3, $generatedFiles);

        $generatedFile1 = file_get_contents($generatedFiles[1]);
        static::assertIsString($generatedFile1);
        $generatedFile2 = file_get_contents($generatedFiles[2]);
        static::assertIsString($generatedFile2);

        // this will throw an exception if the xml is invalid
        new \SimpleXMLElement($generatedFile1);
        new \SimpleXMLElement($generatedFile2);

        $info = stat($generatedFiles[1]);
        static::assertNotFalse($info);

        static::assertLessThan(SitemapWriter::LIMIT_SIZE, $info['size']);
    }

    public function testLimitUrl(): void
    {
        $writer = new SitemapWriter($this->folder, baseUrl: 'https://vivace-project.org');
        $writer->open();

        for ($i = 1; $i <= SitemapWriter::LIMIT_URL + 1; ++$i) {
            $writer->write([
                'url' => str_repeat('x', 40),
                'lastmod' => 'now',
                'change' => 'daily',
            ]);
        }
        $writer->close();

        $generatedFiles = $this->getFiles();

        static::assertCount(3, $generatedFiles);

        $generatedFile1 = file_get_contents($generatedFiles[1]);
        static::assertIsString($generatedFile1);
        $generatedFile2 = file_get_contents($generatedFiles[2]);
        static::assertIsString($generatedFile2);

        // this will throw an exception if the xml is invalid
        $file1 = new \SimpleXMLElement($generatedFile1);
        $file2 = new \SimpleXMLElement($generatedFile2);

        $info = stat($generatedFiles[0]);
        static::assertNotFalse($info);

        static::assertLessThan(SitemapWriter::LIMIT_SIZE, $info['size']);

        $file1Children = $file1->children();
        $file2Children = $file2->children();

        static::assertNotNull($file1Children);
        static::assertNotNull($file2Children);
        static::assertCount(SitemapWriter::LIMIT_URL, $file1Children);
        static::assertCount(1, iterator_to_array($file2Children));
    }

    public function testOnlyTheFirstThousandImagesOfAnUrlAreWritten(): void
    {
        $images = [];
        for ($i = 1; $i <= 1001; ++$i) {
            $images[] = ['url' => \sprintf('https://vivace-project.org/image-%d.jpg', $i)];
        }

        $writer = new SitemapWriter($this->folder, '', ['image'], false);
        $writer->open();
        $writer->write([
            'url' => 'https://vivace-project.org/bundle/',
            'type' => 'image',
            'images' => $images,
        ]);
        $writer->close();

        $generatedFile = file_get_contents($this->folder.'/sitemap_00001.xml');
        static::assertIsString($generatedFile);

        static::assertSame(1000, substr_count($generatedFile, '<image:image>'));
        static::assertStringContainsString('<image:loc>https://vivace-project.org/image-1.jpg</image:loc>', $generatedFile);
        static::assertStringContainsString('<image:loc>https://vivace-project.org/image-1000.jpg</image:loc>', $generatedFile);
        static::assertStringNotContainsString('image-1001.jpg', $generatedFile);
    }

    public function testAutoIndexListsTheSitemapParts(): void
    {
        $writer = new SitemapWriter($this->folder, baseUrl: 'https://vivace-project.org/sitemaps/');
        $writer->open();
        $writer->write(['url' => 'https://vivace-project.org/bundle/']);
        $writer->close();

        $index = file_get_contents($this->folder.'/sitemap.xml');
        static::assertIsString($index);

        $xml = new \SimpleXMLElement($index);
        static::assertCount(1, $xml->sitemap);
        static::assertSame('https://vivace-project.org/sitemaps/sitemap_00001.xml', (string) $xml->sitemap[0]->loc);
    }

    public function testAutoIndexOfAGroup(): void
    {
        $writer = new SitemapWriter($this->folder, 'news', [], true, 'https://vivace-project.org');
        $writer->open();
        $writer->write(['url' => 'https://vivace-project.org/news/']);
        $writer->close();

        static::assertSame([
            $this->folder.'/sitemap_news.xml',
            $this->folder.'/sitemap_news_00001.xml',
        ], $this->getFiles());

        $index = file_get_contents($this->folder.'/sitemap_news.xml');
        static::assertIsString($index);

        $xml = new \SimpleXMLElement($index);
        static::assertCount(1, $xml->sitemap);
        static::assertSame('https://vivace-project.org/sitemap_news_00001.xml', (string) $xml->sitemap[0]->loc);
    }

    public function testAutoIndexListsOnlyThePartsOfItsGroup(): void
    {
        file_put_contents($this->folder.'/sitemap_custom.xml', '<urlset/>');

        foreach (['news_de', 'news', ''] as $groupName) {
            $writer = new SitemapWriter($this->folder, $groupName, [], true, 'https://vivace-project.org');
            $writer->open();
            $writer->write(['url' => 'https://vivace-project.org/'.$groupName]);
            $writer->close();
        }

        static::assertSame([
            $this->folder.'/sitemap.xml',
            $this->folder.'/sitemap_00001.xml',
            $this->folder.'/sitemap_custom.xml',
            $this->folder.'/sitemap_news.xml',
            $this->folder.'/sitemap_news_00001.xml',
            $this->folder.'/sitemap_news_de.xml',
            $this->folder.'/sitemap_news_de_00001.xml',
        ], $this->getFiles());

        $index = file_get_contents($this->folder.'/sitemap.xml');
        static::assertIsString($index);

        $xml = new \SimpleXMLElement($index);
        static::assertCount(1, $xml->sitemap);
        static::assertSame('https://vivace-project.org/sitemap_00001.xml', (string) $xml->sitemap[0]->loc);

        $index = file_get_contents($this->folder.'/sitemap_news.xml');
        static::assertIsString($index);

        $xml = new \SimpleXMLElement($index);
        static::assertCount(1, $xml->sitemap);
        static::assertSame('https://vivace-project.org/sitemap_news_00001.xml', (string) $xml->sitemap[0]->loc);
    }

    public function testAutoIndexAfterASmallerExport(): void
    {
        file_put_contents($this->folder.'/sitemap_custom.xml', '<urlset/>');

        $writer = new SitemapWriter($this->folder, baseUrl: 'https://vivace-project.org');
        $writer->open();

        for ($i = 1; $i <= SitemapWriter::LIMIT_URL + 1; ++$i) {
            $writer->write(['url' => 'https://vivace-project.org/'.$i]);
        }

        $writer->close();

        static::assertFileExists($this->folder.'/sitemap_00002.xml');

        $writer = new SitemapWriter($this->folder, baseUrl: 'https://vivace-project.org');
        $writer->open();
        $writer->write(['url' => 'https://vivace-project.org/bundle/']);
        $writer->close();

        static::assertSame([
            $this->folder.'/sitemap.xml',
            $this->folder.'/sitemap_00001.xml',
            $this->folder.'/sitemap_custom.xml',
        ], $this->getFiles());

        $index = file_get_contents($this->folder.'/sitemap.xml');
        static::assertIsString($index);

        $xml = new \SimpleXMLElement($index);
        static::assertCount(1, $xml->sitemap);
        static::assertSame('https://vivace-project.org/sitemap_00001.xml', (string) $xml->sitemap[0]->loc);
    }

    /**
     * NEXT_MAJOR: Expect an exception instead.
     */
    #[IgnoreDeprecations]
    public function testAutoIndexWithoutBaseUrlIsDeprecated(): void
    {
        $writer = new SitemapWriter($this->folder);
        $writer->open();
        $writer->write(['url' => 'https://vivace-project.org/bundle/']);

        $this->expectUserDeprecationMessage(\sprintf(
            'Generating the sitemap index without passing a base URL to "%s::__construct()" is deprecated'
            .' since vivace-project/exporter 1.1 and will throw an exception in version 2.0.'
            .' Pass the public URL of the sitemap folder or disable the auto index.',
            SitemapWriter::class
        ));

        $writer->close();

        $index = file_get_contents($this->folder.'/sitemap.xml');
        static::assertIsString($index);
        static::assertStringContainsString('<loc>/sitemap_00001.xml</loc>', $index);
    }

    public function testValuesAreEscaped(): void
    {
        $writer = new SitemapWriter($this->folder, '', ['image', 'video'], false);
        $writer->open();
        $writer->write(['url' => 'https://vivace-project.org/search?q=export&page=2']);
        $writer->write([
            'url' => 'https://vivace-project.org/gallery?a=1&b=2',
            'type' => 'image',
            'images' => [['url' => 'https://vivace-project.org/image.jpg?w=100&h=100', 'caption' => 'Fish & Chips <3']],
        ]);
        $writer->write([
            'url' => 'https://vivace-project.org/video?id=1&autoplay=0',
            'type' => 'video',
            'video' => ['title' => 'Tom & Jerry', 'thumbnail' => 'https://vivace-project.org/thumb.jpg?w=1&h=1'],
        ]);
        $writer->close();

        $generatedFile = file_get_contents($this->folder.'/sitemap_00001.xml');
        static::assertIsString($generatedFile);

        // this will throw an exception if the xml is invalid
        $xml = new \SimpleXMLElement($generatedFile);

        static::assertSame('https://vivace-project.org/search?q=export&page=2', (string) $xml->url[0]->loc);
        static::assertSame('Fish & Chips <3', (string) $xml->url[1]->children('image', true)->image->caption);
        static::assertSame('Tom & Jerry', (string) $xml->url[2]->children('video', true)->video->title);
    }

    public function testIndexLocationsAreEscaped(): void
    {
        $writer = new SitemapWriter($this->folder, 'r&d', [], false);
        $writer->open();
        $writer->write(['url' => 'https://vivace-project.org/r&d/']);
        $writer->close();

        SitemapWriter::generateSitemapIndex($this->folder, 'https://vivace-project.org/r&d');

        $index = file_get_contents($this->folder.'/sitemap.xml');
        static::assertIsString($index);

        // this will throw an exception if the xml is invalid
        $xml = new \SimpleXMLElement($index);

        static::assertSame('https://vivace-project.org/r&d/sitemap_r&d_00001.xml', (string) $xml->sitemap[0]->loc);
    }

    public function testAutoIndexLocationsAreEscaped(): void
    {
        $writer = new SitemapWriter($this->folder, 'r&d', [], true, 'https://vivace-project.org/r&d');
        $writer->open();
        $writer->write(['url' => 'https://vivace-project.org/r&d/']);
        $writer->close();

        $index = file_get_contents($this->folder.'/sitemap_r&d.xml');
        static::assertIsString($index);

        // this will throw an exception if the xml is invalid
        $xml = new \SimpleXMLElement($index);

        static::assertCount(1, $xml->sitemap);
        static::assertSame('https://vivace-project.org/r&d/sitemap_r&d_00001.xml', (string) $xml->sitemap[0]->loc);
    }

    /**
     * @return string[]
     */
    public function getFiles(): array
    {
        $files = glob($this->folder.'/*.xml');
        static::assertNotFalse($files);

        sort($files);

        return $files;
    }
}
