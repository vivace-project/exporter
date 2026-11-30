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

final class ConfigurationTest extends TestCase
{
    use ConfigurationTestCaseTrait;

    public function getConfiguration(): Configuration
    {
        return new Configuration();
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
                    'filename' => 'php://output',
                    'show_headers' => true,
                    'show_filters' => true,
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
        $this->expectUserDeprecationMessage('Since vivace-project/exporter 3.x: The "show_headers" option of "vivace_exporter.writers.xml" is deprecated and has no effect, the XML writer always uses the column names. Remove it.');

        $this->processConfiguration([['writers' => ['xml' => ['show_headers' => false]]]]);
    }

    /**
     * NEXT_MAJOR: Remove this test.
     */
    #[IgnoreDeprecations]
    public function testFilenameIsDeprecated(): void
    {
        $this->expectUserDeprecationMessage('Since vivace-project/exporter 3.x: The "filename" option of "vivace_exporter.writers.csv" is deprecated and will be removed in 4.0. The exporter service streams the export into the HTTP response, which only works with the default "php://output". A path to a file breaks the exporter service from the second request on. Remove the option.');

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
