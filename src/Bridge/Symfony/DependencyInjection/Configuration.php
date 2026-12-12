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

use Symfony\Component\Config\Definition\Builder\NodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * This is the class that validates and merges configuration from your app/config files.
 *
 * @author Grégoire Paris <postmaster@greg0ire.fr>
 */
final class Configuration implements ConfigurationInterface
{
    /**
     * The formats of the writers of the bundle, the values of "default_writers".
     *
     * @internal
     */
    public const WRITER_FORMATS = ['csv', 'json', 'ods', 'xls', 'xlsx', 'xml'];

    private const FILENAME_DEPRECATION = 'The "%node%" option of "%path%" is deprecated and will be removed in 2.0.'
        .' The exporter service streams the export into the HTTP response, which only works with the default "php://output".'
        .' A path to a file breaks the exporter service from the second request on. Remove the option.';

    private SpreadsheetEngines $engines;

    /**
     * @param SpreadsheetEngines|null $engines the installed libraries for XLSX and ODS, detected by default
     */
    public function __construct(?SpreadsheetEngines $engines = null)
    {
        $this->engines = $engines ?? SpreadsheetEngines::installed();
    }

    /**
     * @return TreeBuilder<'array'>
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $engines = $this->engines;
        $treeBuilder = new TreeBuilder('vivace_exporter');

        $treeBuilder
            ->getRootNode()
            ->children()
                ->arrayNode('exporter')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('default_writers')
                            ->info('the formats offered by the exporter service')
                            ->defaultValue($this->getDefaultWriters())
                            // a list in an environment specific file replaces the general list
                            ->performNoDeepMerging()
                            ->prototype('enum')
                                ->values(self::WRITER_FORMATS)
                            ->end()
                            ->validate()
                                ->ifTrue(static fn (array $writers): bool => \in_array('xlsx', $writers, true) && !$engines->isAvailable('xlsx', SpreadsheetEngines::AUTO))
                                ->thenInvalid('The "xlsx" writer needs "phpoffice/phpspreadsheet" or "openspout/openspout" with the "zip" extension of PHP, install one of them or remove "xlsx" from the default writers %s.')
                            ->end()
                            ->validate()
                                ->ifTrue(static fn (array $writers): bool => \in_array('ods', $writers, true) && !$engines->isAvailable('ods', SpreadsheetEngines::AUTO))
                                ->thenInvalid('The "ods" writer needs "openspout/openspout" with the "zip" extension of PHP or "phpoffice/phpspreadsheet" 5.10 or later, install one of them or remove "ods" from the default writers %s.')
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('writers')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('csv')
                            ->addDefaultsIfNotSet()
                            ->children()
                                // NEXT_MAJOR: Remove the "filename" option.
                                ->scalarNode('filename')
                                    ->defaultValue('php://output')
                                    ->info('path to the output file')
                                    ->setDeprecated(
                                        'vivace-project/exporter',
                                        '1.1',
                                        self::FILENAME_DEPRECATION
                                    )
                                ->end()
                                ->scalarNode('delimiter')
                                    ->defaultValue(',')
                                    ->info('delimits csv values')
                                    ->validate()
                                        ->ifTrue(static fn (mixed $value): bool => !\is_string($value) || 1 !== \strlen($value))
                                        ->thenInvalid('The CSV delimiter must be exactly one character, %s given.')
                                    ->end()
                                ->end()
                                ->scalarNode('enclosure')
                                    ->defaultValue('"')
                                    ->info('will be used when a value contains the delimiter')
                                    ->validate()
                                        ->ifTrue(static fn (mixed $value): bool => !\is_string($value) || 1 !== \strlen($value))
                                        ->thenInvalid('The CSV enclosure must be exactly one character, %s given.')
                                    ->end()
                                ->end()
                                ->scalarNode('escape')
                                    ->defaultValue('\\')
                                    ->info('will be used when a value contains the enclosure, an empty string disables it (RFC 4180)')
                                    ->validate()
                                        ->ifTrue(static fn (mixed $value): bool => !\is_string($value) || \strlen($value) > 1)
                                        ->thenInvalid('The CSV escape character must be one character or an empty string, %s given.')
                                    ->end()
                                ->end()
                                ->booleanNode('show_headers')
                                    ->defaultValue(true)
                                    ->info('add column names as the first line')
                                ->end()
                                ->booleanNode('with_bom')
                                    ->defaultValue(false)
                                    ->info('include the byte order mark')
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('json')
                            ->addDefaultsIfNotSet()
                            ->children()
                                // NEXT_MAJOR: Remove the "filename" option.
                                ->scalarNode('filename')
                                    ->defaultValue('php://output')
                                    ->info('path to the output file')
                                    ->setDeprecated(
                                        'vivace-project/exporter',
                                        '1.1',
                                        self::FILENAME_DEPRECATION
                                    )
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('xls')
                            ->addDefaultsIfNotSet()
                            ->children()
                                // NEXT_MAJOR: Remove the "filename" option.
                                ->scalarNode('filename')
                                    ->defaultValue('php://output')
                                    ->info('path to the output file')
                                    ->setDeprecated(
                                        'vivace-project/exporter',
                                        '1.1',
                                        self::FILENAME_DEPRECATION
                                    )
                                ->end()
                                ->booleanNode('show_headers')
                                    ->defaultValue(true)
                                    ->info('add column names as the first line')
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('xlsx')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->append($this->createEngineNode('xlsx'))
                                // NEXT_MAJOR: Remove the "filename" option.
                                ->scalarNode('filename')
                                    ->defaultValue('php://output')
                                    ->info('path to the output file')
                                    ->setDeprecated(
                                        'vivace-project/exporter',
                                        '1.1',
                                        self::FILENAME_DEPRECATION
                                    )
                                ->end()
                                ->booleanNode('show_headers')
                                    ->defaultValue(true)
                                    ->info('add column names as the first line')
                                ->end()
                                ->booleanNode('show_filters')
                                    ->defaultValue(true)
                                    ->info('add filters in the first line')
                                ->end()
                                ->append($this->createTemporaryDirectoryNode())
                            ->end()
                        ->end()
                        ->arrayNode('ods')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->append($this->createEngineNode('ods'))
                                ->booleanNode('show_headers')
                                    ->defaultValue(true)
                                    ->info('add column names as the first line')
                                ->end()
                                ->booleanNode('show_filters')
                                    ->defaultValue(true)
                                    ->info('add filters in the first line')
                                ->end()
                                ->append($this->createTemporaryDirectoryNode())
                            ->end()
                        ->end()
                        ->arrayNode('xml')
                            ->addDefaultsIfNotSet()
                            ->children()
                                // NEXT_MAJOR: Remove the "filename" option.
                                ->scalarNode('filename')
                                    ->defaultValue('php://output')
                                    ->info('path to the output file')
                                    ->setDeprecated(
                                        'vivace-project/exporter',
                                        '1.1',
                                        self::FILENAME_DEPRECATION
                                    )
                                ->end()
                                // NEXT_MAJOR: Remove the "show_headers" option of the XML writer.
                                ->booleanNode('show_headers')
                                    ->defaultValue(true)
                                    ->info('has no effect, the XML writer always uses the column names')
                                    ->setDeprecated(
                                        'vivace-project/exporter',
                                        '1.1',
                                        'The "%node%" option of "%path%" is deprecated and has no effect, the XML writer always uses the column names. Remove it.'
                                    )
                                ->end()
                                ->scalarNode('main_element')
                                    ->defaultValue('datas')
                                    ->info('name of the wrapping element')
                                ->end()
                                ->scalarNode('child_element')
                                    ->defaultValue('data')
                                    ->info('name of elements corresponding to rows')
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }

    /**
     * The formats of the exporter service without configuration: ods only on request, so that an application gets no
     * new format in its exports when it updates.
     *
     * @return string[]
     */
    private function getDefaultWriters(): array
    {
        $fields = ['csv', 'json', 'xls', 'xml'];

        if ($this->engines->isAvailable('xlsx', SpreadsheetEngines::AUTO)) {
            $fields[] = 'xlsx';
        }

        return $fields;
    }

    private function createEngineNode(string $format): NodeDefinition
    {
        $engines = $this->engines;
        $node = (new TreeBuilder('engine', 'enum'))->getRootNode();
        $node
            ->values(SpreadsheetEngines::ENGINES)
            ->defaultValue(SpreadsheetEngines::AUTO)
            ->info(\sprintf('the library that writes %s: auto, phpspreadsheet or openspout', strtoupper($format)))
            ->validate()
                ->ifTrue(static fn (string $engine): bool => SpreadsheetEngines::PHPSPREADSHEET === $engine && !$engines->isAvailable($format, $engine))
                ->thenInvalid(\sprintf('The "phpspreadsheet" engine of the "%s" writer needs the "phpoffice/phpspreadsheet" package%s.', $format, 'ods' === $format ? ' in version 5.10 or later' : ''))
            ->end()
            ->validate()
                ->ifTrue(static fn (string $engine): bool => SpreadsheetEngines::OPENSPOUT === $engine && !$engines->isAvailable($format, $engine))
                ->thenInvalid(\sprintf('The "openspout" engine of the "%s" writer needs the "openspout/openspout" package and the "zip" extension of PHP.', $format))
            ->end();

        return $node;
    }

    private function createTemporaryDirectoryNode(): NodeDefinition
    {
        $node = (new TreeBuilder('temporary_directory', 'scalar'))->getRootNode();
        $node
            ->defaultNull()
            ->info('where the OpenSpout writer keeps the files of an export until it is finished, null for the temporary directory of the system')
            ->validate()
                ->ifTrue(static fn (mixed $directory): bool => null !== $directory && (!\is_string($directory) || '' === $directory))
                ->thenInvalid('The temporary directory must be a path or null, %s given.')
            ->end();

        return $node;
    }
}
