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
file under the given name. ``getAvailableFormats()`` returns the formats of the
exporter service; ``getResponse()`` throws a ``\RuntimeException`` for any
other format.

The Default Writers
-------------------

The exporter service has the writers listed in ``default_writers``. Without
configuration, these are ``csv``, ``json``, ``xls`` and ``xml``, and ``xlsx``
when ``phpoffice/phpspreadsheet`` is installed. To offer fewer formats, list
them:

.. code-block:: yaml

    # config/packages/vivace_exporter.yaml
    vivace_exporter:
        exporter:
            default_writers: [csv, xlsx, json]

The list accepts these five formats; ``xlsx`` needs PhpSpreadsheet.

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

Each option is also available as a container parameter, for example
``vivace.exporter.writer.csv.delimiter``. The `Configuration Reference`_ lists
all options; :doc:`/reference/outputs` explains what they do.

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
``vivace.exporter.writer.xlsx``     ``Vivace\Exporter\Writer\XlsxWriter`` (only with
                                    ``phpoffice/phpspreadsheet``)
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
            # plus xlsx when phpoffice/phpspreadsheet is installed
            default_writers: [csv, json, xls, xml, xlsx]

        writers:
            csv:
                # where the writer writes; php://output sends the export to the response
                filename: 'php://output'
                delimiter: ','
                enclosure: '"'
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
                filename: 'php://output'
                show_headers: true
                # filter buttons in the header line
                show_filters: true
            xml:
                filename: 'php://output'
                # has no effect: the XML writer writes no header line
                show_headers: true
                # the element around all rows
                main_element: datas
                # the element of each row
                child_element: data

.. _`vivace-project/admin-bundle`: https://github.com/vivace-project/admin-bundle
