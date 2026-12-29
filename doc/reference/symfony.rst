Symfony Integration
===================

``VivaceExporterBundle`` registers a writer service for each standard format
and the exporter service ``vivace.exporter.exporter``, which streams an export
as an HTTP response. Register the bundle as described in the
:doc:`installation </index>`.

Streaming an Export from a Controller
-------------------------------------

The exporter service implements ``Vivace\Exporter\ExporterInterface``; type-hint
this interface to get it injected. Its ``getResponse()`` method takes the
format, the file name for the download and a :doc:`source </reference/sources>`,
and returns a ``StreamedResponse`` that writes the rows while it sends them::

    // src/Controller/OrderExportController.php
    namespace App\Controller;

    use App\Repository\OrderRepository;
    use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
    use Symfony\Component\HttpFoundation\Response;
    use Symfony\Component\Routing\Attribute\Route;
    use Vivace\Exporter\ExporterInterface;
    use Vivace\Exporter\Source\DoctrineORMQuerySourceIterator;

    final class OrderExportController extends AbstractController
    {
        #[Route('/orders/export.{format}', name: 'order_export', requirements: ['format' => 'csv|json'])]
        public function __invoke(string $format, OrderRepository $orders, ExporterInterface $exporter): Response
        {
            $query = $orders->createQueryBuilder('o')->orderBy('o.number')->getQuery();

            $source = new DoctrineORMQuerySourceIterator($query, [
                'Number' => 'number',
                'Customer' => 'customer.name',
                'Order date' => 'orderDate',
            ]);

            return $exporter->getResponse($format, 'orders.'.$format, $source);
        }
    }

The response has the MIME type of the writer and asks the browser to save the
file under the given name. The name may contain any character: ``/`` and
``\`` become ``_``, and a name with a quote, a percent sign or characters
outside printable ASCII, such as ``Orders Zürich.csv``, is sent in UTF-8 as
RFC 6266 describes it, together with an ASCII fallback.
``getAvailableFormats()`` returns the formats of the exporter service;
``getResponse()`` throws a ``\RuntimeException`` for any other format.

The Default Writers
-------------------

The exporter service has the writers listed in ``default_writers``. Without
configuration, these are ``csv``, ``json``, ``xls`` and ``xml``, and ``xlsx``
when ``openspout/openspout`` or ``phpoffice/phpspreadsheet`` is installed. To
offer other formats, list them:

.. code-block:: yaml

    # config/packages/vivace_exporter.yaml
    vivace_exporter:
        exporter:
            default_writers: [csv, xlsx, ods, json]

The list accepts ``csv``, ``json``, ``ods``, ``xls``, ``xlsx`` and ``xml``;
``xlsx`` needs OpenSpout or PhpSpreadsheet, ``ods`` OpenSpout or
PhpSpreadsheet 5.10 or later. Any other value, and a format whose library is
missing, is a configuration error. ``ods`` is never a default writer: an
application offers it when it lists it, so an update adds no format to its
exports.

A list in the configuration of an environment, such as
``config/packages/prod/vivace_exporter.yaml``, replaces the list of
``config/packages/vivace_exporter.yaml`` instead of adding to it.

XLSX and ODS
------------

The ``xlsx`` and ``ods`` writers use one of two libraries, which their
``engine`` option chooses:

* ``openspout`` uses `OpenSpout`_ (``composer require openspout/openspout``),
  which keeps only the current row in memory and writes the others to a
  temporary directory;
* ``phpspreadsheet`` uses `PhpSpreadsheet`_
  (``composer require phpoffice/phpspreadsheet``), which keeps the whole
  spreadsheet in memory; for ``ods``, it needs version 5.10 or later, because
  older versions write a date to ODS as a number;
* ``auto``, the default, uses the library that is installed. With both, it
  uses PhpSpreadsheet for ``xlsx``, as before there was a choice, and OpenSpout
  for ``ods``.

=====================  =================  =================
Installed              ``xlsx`` (auto)    ``ods`` (auto)
=====================  =================  =================
only PhpSpreadsheet    PhpSpreadsheet     PhpSpreadsheet
only OpenSpout         OpenSpout          OpenSpout
both                   PhpSpreadsheet     OpenSpout
none                   not available      not available
=====================  =================  =================

With PhpSpreadsheet before 5.10, ``auto`` uses OpenSpout for ``ods``, and
without OpenSpout, ``ods`` is not available.

For large exports, choose OpenSpout. It needs a fraction of the memory of
PhpSpreadsheet and is several times faster; :doc:`/reference/outputs` explains
the writers:

.. code-block:: yaml

    # config/packages/vivace_exporter.yaml
    vivace_exporter:
        writers:
            xlsx:
                engine: openspout

An engine whose library is missing is a configuration error, and so is
``phpspreadsheet`` for ``ods`` with PhpSpreadsheet before 5.10. Both libraries
create the same cells, so a change of the engine changes nothing in the cells
of an export, apart from the last digits of some floats with more than 14
significant digits (see :doc:`/reference/outputs`).

OpenSpout keeps the files of an export in a directory of its own below the
temporary directory of the system until the export is finished: about 0.5 KB
per row for XLSX and 1.6 KB for ODS with ten columns. If that directory is
small, or a ``tmpfs`` that keeps its files in memory, set another one with
``temporary_directory``:

.. code-block:: yaml

    # config/packages/vivace_exporter.yaml
    vivace_exporter:
        writers:
            xlsx:
                engine: openspout
                temporary_directory: '%kernel.project_dir%/var/exports'
            ods:
                temporary_directory: '%kernel.project_dir%/var/exports'

The directory must exist and be writable. PhpSpreadsheet ignores the option.

Configuring the Writers
-----------------------

The options of the writers are under ``writers``. This configuration makes CSV
files that Microsoft Excel opens correctly in regions where it expects a
semicolon:

.. code-block:: yaml

    # config/packages/vivace_exporter.yaml
    vivace_exporter:
        writers:
            csv:
                delimiter: ';'
                with_bom: true

The bundle checks the characters of the CSV writer when the container is
compiled: the delimiter and the enclosure must be exactly one character, the
escape character one character or an empty string, for CSV as RFC 4180
describes it.

Each option is also available as a container parameter, for example
``vivace.exporter.writer.csv.delimiter``. The `Configuration Reference`_ lists
all options; :doc:`/reference/outputs` explains what they do.

.. note::

    The ``filename`` options of the writers are deprecated since 1.1 and will
    be removed in 2.0. The exporter service streams the export into the HTTP
    response, which only works with the default ``php://output``; a path to a
    file breaks the exporter service from the second request on. Remove the
    options. To export into a file, create the writer yourself and run the
    export with ``Vivace\Exporter\Handler`` (see :doc:`/getting_started`).
    The option ``writers.xml.show_headers`` is deprecated since 1.1 as well:
    it has no effect, because the XML writer always uses the column names.
    Remove it.

Adding a Custom Writer
----------------------

To add a format, register a writer that implements
``Vivace\Exporter\Writer\TypedWriterInterface`` (such as the ``TsvWriter`` of
:doc:`/reference/outputs`) as a service with the tag ``vivace.exporter.writer``:

.. code-block:: yaml

    # config/services.yaml
    services:
        # ...

        App\Export\TsvWriter:
            tags: ['vivace.exporter.writer']

The format comes from the ``getFormat()`` method of the writer. If your writer
has the format of one of the default writers, remove that format from
``default_writers``, otherwise only one of the two writers is used.

Exports in VivaceAdminBundle
----------------------------

When ``VivaceExporterBundle`` is registered, the lists of VivaceAdminBundle
offer an export in the formats of the exporter service. An admin can offer
other formats by returning them from ``getExportFormats()``::

    // src/Admin/OrderAdmin.php
    public function getExportFormats(): array
    {
        return ['csv', 'xlsx', 'json'];
    }

The fields of the export are described in the documentation of
`vivace-project/admin-bundle`_.

Services
--------

==================================  ==========================================================
Service ID                          Class
==================================  ==========================================================
``vivace.exporter.exporter``        ``Vivace\Exporter\Exporter`` (public; also available as
                                    ``Vivace\Exporter\Exporter`` and
                                    ``Vivace\Exporter\ExporterInterface``)
``vivace.exporter.writer.csv``      ``Vivace\Exporter\Writer\CsvWriter``
``vivace.exporter.writer.json``     ``Vivace\Exporter\Writer\JsonWriter``
``vivace.exporter.writer.xls``      ``Vivace\Exporter\Writer\XlsWriter``
``vivace.exporter.writer.xlsx``     ``Vivace\Exporter\Writer\XlsxWriter`` (``phpspreadsheet``)
                                    or ``Vivace\Exporter\Writer\OpenSpoutXlsxWriter``
                                    (``openspout``), after the engine; missing when
                                    neither library is installed
``vivace.exporter.writer.ods``      ``Vivace\Exporter\Writer\OpenSpoutOdsWriter``
                                    (``openspout``) or
                                    ``Vivace\Exporter\Writer\PhpSpreadsheetOdsWriter``
                                    (``phpspreadsheet``), after the engine; missing
                                    without OpenSpout and PhpSpreadsheet 5.10 or
                                    later
``vivace.exporter.writer.xml``      ``Vivace\Exporter\Writer\XmlWriter``
==================================  ==========================================================

Configuration Reference
-----------------------

These are the available options and their defaults:

.. code-block:: yaml

    # config/packages/vivace_exporter.yaml
    vivace_exporter:
        exporter:
            # the formats of the exporter service: csv, json, xls and xml,
            # plus xlsx when openspout/openspout or phpoffice/phpspreadsheet
            # is installed; ods only when it is listed
            default_writers: [csv, json, xls, xml, xlsx]

        writers:
            csv:
                # deprecated since 1.1 and removed in 2.0, like every
                # filename option
                filename: 'php://output'
                # exactly one character each
                delimiter: ','
                enclosure: '"'
                # one character, or '' for CSV as RFC 4180 describes it
                escape: '\'
                # the column names as the first line
                show_headers: true
                # a UTF-8 byte order mark at the start of the file
                with_bom: false
            json:
                filename: 'php://output'
            xls:
                filename: 'php://output'
                show_headers: true
            xlsx:
                # the library: auto, phpspreadsheet or openspout
                engine: auto
                filename: 'php://output'
                show_headers: true
                # filter buttons in the header line
                show_filters: true
                # where OpenSpout keeps the files of an export until it is
                # finished; null for the temporary directory of the system
                temporary_directory: null
            ods:
                engine: auto
                show_headers: true
                show_filters: true
                temporary_directory: null
            xml:
                filename: 'php://output'
                # deprecated since 1.1, has no effect: the XML writer writes
                # no header line
                show_headers: true
                # the element around all rows
                main_element: datas
                # the element of each row
                child_element: data

.. _`OpenSpout`: https://github.com/openspout/openspout
.. _`PhpSpreadsheet`: https://phpspreadsheet.readthedocs.io/
.. _`vivace-project/admin-bundle`: https://github.com/vivace-project/admin-bundle
