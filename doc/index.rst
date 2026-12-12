Vivace Exporter
===============

Vivace Exporter writes data from a source, such as a Doctrine query, a CSV file
or a PHP array, to an output format such as CSV, JSON, XML or an Excel
spreadsheet. Most sources and writers handle one row at a time, so an export of
many rows does not need much memory.

The package is a PHP library that works in any application. Its Symfony bundle,
``VivaceExporterBundle``, adds a service that turns an export into a streamed
HTTP response. VivaceAdminBundle uses that service for the export of its lists.

Table of Contents
-----------------

* :doc:`Getting Started </getting_started>` (sources, writers, the handler, a
  first export)
* :doc:`Sources </reference/sources>` (arrays and iterators, CSV and XML files,
  Doctrine ORM and DBAL, PDO, sitemap URLs, chained sources, custom sources)
* :doc:`Outputs </reference/outputs>` (CSV, JSON, XML, XLS, XLSX, ODS, Excel
  XML, sitemap, GSA feed, custom writers)
* :doc:`Symfony Integration </reference/symfony>` (exporter service, streamed
  responses, the libraries of XLSX and ODS, writer configuration, custom
  writers, admin exports)

Technical Requirements
----------------------

Vivace Exporter requires the following:

* PHP 8.2 or higher;
* for the Symfony bundle: Symfony 7.4, or Symfony 8.1 or higher.

Some sources and writers need packages that the library does not install
itself:

* ``openspout/openspout`` (4.28 or 5) or ``phpoffice/phpspreadsheet`` for the
  XLSX and ODS writers, for ODS PhpSpreadsheet 5.10 or later;
* ``doctrine/orm`` and ``symfony/property-access`` for the Doctrine ORM source;
* ``doctrine/dbal`` for the Doctrine DBAL source;
* ``symfony/routing`` for the source of sitemap URLs;
* ``symfony/http-foundation`` for ``Vivace\Exporter\Exporter``, which builds
  the HTTP responses.

A Symfony application has most of them already.

Installation
------------

Run the following command to install the library:

.. code-block:: terminal

    $ composer require vivace-project/exporter

To export to XLSX or ODS, install OpenSpout as well. It needs little memory
for any number of rows:

.. code-block:: terminal

    $ composer require openspout/openspout

PhpSpreadsheet writes XLSX too, and ODS from version 5.10 on, with the whole
spreadsheet in memory:

.. code-block:: terminal

    $ composer require phpoffice/phpspreadsheet

That is all you need to use the library on its own; continue with the
:doc:`getting started guide </getting_started>`.

Enabling the Symfony Bundle
~~~~~~~~~~~~~~~~~~~~~~~~~~~

Symfony Flex does not register the bundle of this package, so add it to the
``config/bundles.php`` file of your application::

    // config/bundles.php
    return [
        // ...
        Vivace\Exporter\Bridge\Symfony\VivaceExporterBundle::class => ['all' => true],
    ];

The bundle works without configuration. Read :doc:`/reference/symfony` to use
the exporter service in your controllers and to configure its writers.

Credits
-------

This documentation is based on the documentation of the Sonata Project's
``sonata-project/exporter``, released under the MIT License.
