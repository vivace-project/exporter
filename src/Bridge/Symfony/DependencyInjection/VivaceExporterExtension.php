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

namespace Vivace\Exporter\Bridge\Symfony\DependencyInjection;

use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

/**
 * @author Grégoire Paris <postmaster@greg0ire.fr>
 */
final class VivaceExporterExtension extends Extension
{
    private SpreadsheetEngines $engines;

    /**
     * @param SpreadsheetEngines|null $engines the installed libraries for XLSX and ODS, detected by default
     */
    public function __construct(?SpreadsheetEngines $engines = null)
    {
        $this->engines = $engines ?? SpreadsheetEngines::installed();
    }

    /**
     * @param array<mixed> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $processor = new Processor();
        $configuration = new Configuration($this->engines);
        $config = $processor->processConfiguration($configuration, $configs);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.php');

        $this->configureSpreadsheetWriters($container, $config['writers']);
        $this->configureExporter($container, $config['exporter']);
        $this->configureWriters($container, $config['writers']);
    }

    /**
     * @param array<mixed> $config
     */
    public function getConfiguration(array $config, ContainerBuilder $container): Configuration
    {
        return new Configuration($this->engines);
    }

    /**
     * Registers the XLSX and ODS writers with the class of their engine; without its library, a writer is missing.
     *
     * @param array<string, array<string, mixed>> $config
     */
    private function configureSpreadsheetWriters(ContainerBuilder $container, array $config): void
    {
        foreach (SpreadsheetEngines::FORMATS as $format) {
            $engine = $this->engines->resolve($format, (string) $config[$format]['engine']);
            if (null === $engine) {
                continue;
            }

            $parameter = static fn (string $key): string => \sprintf('%%vivace.exporter.writer.%s.%s%%', $format, $key);
            $arguments = [
                // NEXT_MAJOR: Use "php://output" for xlsx as well.
                'xlsx' === $format ? $parameter('filename') : 'php://output',
                $parameter('show_headers'),
                $parameter('show_filters'),
            ];

            if (SpreadsheetEngines::OPENSPOUT === $engine) {
                $arguments[] = $parameter('temporary_directory');
            }

            $container->setDefinition(
                'vivace.exporter.writer.'.$format,
                new Definition(SpreadsheetEngines::writerClass($format, $engine), $arguments)
            );
        }
    }

    /**
     * @param array<string, array<string>> $config
     */
    private function configureExporter(ContainerBuilder $container, array $config): void
    {
        foreach (Configuration::WRITER_FORMATS as $format) {
            if (\in_array($format, $config['default_writers'], true)) {
                $container->getDefinition('vivace.exporter.writer.'.$format)->addTag(
                    'vivace.exporter.writer'
                );
            }
        }
    }

    /**
     * @param array<string, array<string, mixed>> $config
     */
    private function configureWriters(ContainerBuilder $container, array $config): void
    {
        foreach ($config as $format => $settings) {
            foreach ($settings as $key => $value) {
                $container->setParameter(\sprintf(
                    'vivace.exporter.writer.%s.%s',
                    $format,
                    $key
                ), $value);
            }
        }
    }
}
