Outputs
=======

A writer implements ``Vivace\Exporter\Writer\WriterInterface`` with three
methods: ``open()``, ``write(array $data)`` for each row and ``close()``. The
handler calls them in this order.

Writers that produce a file of a known type also implement
``Vivace\Exporter\Writer\TypedWriterInterface``, which adds the name of the
format and its MIME type. Only typed writers work with the exporter service of
the :doc:`Symfony integration </reference/symfony>`, which needs both for the
HTTP response.

All writers are in the ``Vivace\Exporter\Writer`` namespace:

====================  ==========  ===================================================================
Writer                Format      MIME type
====================  ==========  ===================================================================
``CsvWriter``         ``csv``     ``text/csv``
``JsonWriter``        ``json``    ``application/json``
``XmlWriter``         ``xml``     ``text/xml``
``XlsWriter``         ``xls``     ``application/vnd.ms-excel``
``XlsxWriter``        ``xlsx``    ``application/vnd.openxmlformats-officedocument.spreadsheetml.sheet``
``XmlExcelWriter``    (untyped)
``SitemapWriter``     (untyped)
``GsaFeedWriter``     (untyped)
``InMemoryWriter``    (untyped)
====================  ==========  ===================================================================

``FormattedBoolWriter`` is not a format of its own but changes the values for
another writer (see `Yes and No Instead of Booleans`_).

The header line of the tabular formats (CSV, XLS, XLSX, Excel XML) consists of
the keys of the first row.

CSV
---

``CsvWriter`` writes a CSV file::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Writer\CsvWriter;

    $writer = new CsvWriter(
        filename: 'customers.csv',
        delimiter: ';',
        enclosure: '"',
        escape: '\\',
        showHeaders: true,
        withBom: true,
        terminate: "\r\n",
    );

Only ``filename`` is required. The other arguments default to ``,`` for the
delimiter, ``"`` for the enclosure, ``\`` for the escape character, ``true``
for ``showHeaders``, ``false`` for ``withBom`` and ``"\n"`` for ``terminate``,
the line ending. The delimiter, the enclosure and the escape character must be
single characters. ``withBom`` starts the file with a UTF-8 byte order mark.

.. tip::

    Microsoft Excel opens CSV files with the list separator of the operating
    system, which is ``;`` in many European regions, and recognizes UTF-8 by
    the byte order mark. ``delimiter: ';'`` and ``withBom: true`` make a file
    that opens correctly there.

JSON
----

``JsonWriter`` writes the rows as a JSON array with one object per row::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Writer\JsonWriter;

    $writer = new JsonWriter('customers.json');

XML
---

``XmlWriter`` writes one element per row inside a main element. Each column
becomes a child element named after its key, with the value in a CDATA
section::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Writer\XmlWriter;

    $writer = new XmlWriter('customers.xml', mainElement: 'customers', childElement: 'customer');

The result:

.. code-block:: xml

    <?xml version="1.0" ?>
    <customers>
    <customer>
    <number><![CDATA[C-1001]]></number>
    <name><![CDATA[Huber Bakery]]></name>
    </customer>
    </customers>

The default element names are ``datas`` and ``data``. The keys of the rows must
be valid XML element names, and the values must be scalars or ``null``; an
array or an object throws an exception.

XLS
---

``XlsWriter`` writes an HTML table that Microsoft Excel opens as a
spreadsheet. It needs no further package::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Writer\XlsWriter;

    $writer = new XlsWriter('customers.xls', showHeaders: true);

XLSX
----

``XlsxWriter`` writes a real Excel workbook with `PhpSpreadsheet`_, which you
install with ``composer require phpoffice/phpspreadsheet``::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Writer\XlsxWriter;

    $writer = new XlsxWriter('customers.xlsx', showHeaders: true, showFilters: true);

With ``showHeaders`` and ``showFilters`` (both default ``true``), the header
line gets filter buttons. Integers, floats and booleans get cells of their
type, ``null`` an empty cell. A string in the format ``D, d M Y H:i:s O``
(``Fri, 04 Dec 2026 09:20:00 +0000``, the date format ``'r'`` that the Doctrine
ORM source uses by default) becomes a date cell. All other strings are text,
also numbers in strings such as the decimal values of Doctrine.

.. note::

    PhpSpreadsheet keeps the whole workbook in memory until ``close()`` saves
    it. For very large exports, prefer CSV.

Excel XML
---------

``XmlExcelWriter`` writes a spreadsheet in the XML format of Microsoft Excel
2003 (SpreadsheetML). Its third argument sets the cell types: a type for all
columns (such as ``'Number'`` or ``'String'``), an array per column name, or
``null`` (the default) to use ``Number`` for numeric values and ``String`` for
all others::

    // src/Export/ProductExport.php
    use Vivace\Exporter\Writer\XmlExcelWriter;

    $writer = new XmlExcelWriter('products.xml', true, ['ean' => 'String', 'price' => 'Number']);

Sitemap
-------

``SitemapWriter`` writes an XML sitemap for search engines into a directory.
Each row needs a ``url`` key and may have the keys ``lastmod`` (a date that
``\DateTime`` understands, default ``now``), ``changefreq`` (default
``weekly``) and ``priority`` (default ``0.5``). The :doc:`sitemap source
<sources>` adds URLs from Symfony routes to the rows of another source::

    // src/Sitemap/ProductSitemap.php
    use Vivace\Exporter\Handler;
    use Vivace\Exporter\Writer\SitemapWriter;

    $writer = new SitemapWriter('public/sitemaps', 'products', [], false);
    Handler::create($source, $writer)->export();

    SitemapWriter::generateSitemapIndex(
        'public/sitemaps',
        'https://shop.example.com/sitemaps',
        'sitemap_*.xml',
        'sitemap.xml',
    );

The writer names its files after the group name of the second argument
(``sitemap_products_00001.xml``) and starts a new file after 50,000 URLs or 10
MB. ``generateSitemapIndex()`` then writes the index ``sitemap.xml`` that lists
all files of the directory matching the pattern, with the base URL of the
second argument. Pass ``false`` as the fourth argument of the writer
(``autoIndex``) and write the index yourself like this: the automatic index
that ``close()`` writes otherwise does not list the sitemap files.

For image and video sitemaps, list ``image`` or ``video`` in the third argument
to declare their XML namespaces. A row of type ``image`` has a list of images,
a row of type ``video`` an array with the properties of the video; these rows
have no ``lastmod``, ``changefreq`` or ``priority``::

    // src/Sitemap/MediaSitemap.php
    $writer = new SitemapWriter('public/sitemaps', 'media', ['image', 'video'], false);

    $rows = [
        [
            'url' => 'https://shop.example.com/de/products/croissant',
            'type' => 'image',
            'images' => [['url' => 'https://shop.example.com/images/croissant.jpg', 'title' => 'Croissant']],
        ],
        [
            'url' => 'https://shop.example.com/de/bakery-tour',
            'type' => 'video',
            'video' => [
                'thumbnail' => 'https://shop.example.com/images/tour.jpg',
                'title' => 'A tour of the bakery',
                'description' => 'How the bread is made.',
                'content_loc' => 'https://shop.example.com/videos/tour.mp4',
            ],
        ],
    ];

GSA Feed
--------

``GsaFeedWriter`` writes feed files for the Google Search Appliance into a
directory (``feed_00001.xml`` and more, up to 30 MB each). Each row needs the
keys ``url``, ``mime_type`` and ``action``::

    // src/Search/SearchFeed.php
    use Vivace\Exporter\Writer\GsaFeedWriter;

    $writer = new GsaFeedWriter(
        new \SplFileInfo('var/gsa'),
        'https://gsa.example.com/gsafeed.dtd',
        'shop',
        'incremental',
    );

The arguments are the directory, the URL of the DTD, the data source and the
feed type (``full``, ``incremental`` or ``metadata-and-url``).

In Memory
---------

``InMemoryWriter`` keeps the rows in an array that ``getElements()`` returns,
for example in tests. ``close()`` discards the rows, so read them before the
writer is closed.

Yes and No Instead of Booleans
------------------------------

``FormattedBoolWriter`` wraps another writer and replaces ``true`` and
``false`` by labels (default ``yes`` and ``no``) before it passes a row on::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Writer\CsvWriter;
    use Vivace\Exporter\Writer\FormattedBoolWriter;

    $writer = new FormattedBoolWriter(new CsvWriter('customers.csv'), 'ja', 'nein');

It implements only ``WriterInterface``, so it is not a format of the exporter
service.

Custom Writers
--------------

To write another format, implement ``WriterInterface``, or
``TypedWriterInterface`` if the writer should be a format of the exporter
service. This writer creates tab-separated values with the CSV writer::

    // src/Export/TsvWriter.php
    namespace App\Export;

    use Vivace\Exporter\Writer\CsvWriter;
    use Vivace\Exporter\Writer\TypedWriterInterface;

    final class TsvWriter implements TypedWriterInterface
    {
        private CsvWriter $writer;

        public function __construct(string $filename = 'php://output')
        {
            $this->writer = new CsvWriter($filename, "\t");
        }

        public function getDefaultMimeType(): string
        {
            return 'text/tab-separated-values';
        }

        public function getFormat(): string
        {
            return 'tsv';
        }

        public function open(): void
        {
            $this->writer->open();
        }

        public function write(array $data): void
        {
            $this->writer->write($data);
        }

        public function close(): void
        {
            $this->writer->close();
        }
    }

The format is a short name without spaces, such as the file extension. To add
the writer to the exporter service, see :doc:`/reference/symfony`.

.. _`PhpSpreadsheet`: https://phpspreadsheet.readthedocs.io/
