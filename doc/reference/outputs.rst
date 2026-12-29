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

=============================  ==========  ===================================================================
Writer                         Format      MIME type
=============================  ==========  ===================================================================
``CsvWriter``                  ``csv``     ``text/csv``
``JsonWriter``                 ``json``    ``application/json``
``XmlWriter``                  ``xml``     ``text/xml``
``XlsWriter``                  ``xls``     ``application/vnd.ms-excel``
``XlsxWriter``                 ``xlsx``    ``application/vnd.openxmlformats-officedocument.spreadsheetml.sheet``
``OpenSpoutXlsxWriter``        ``xlsx``    ``application/vnd.openxmlformats-officedocument.spreadsheetml.sheet``
``OpenSpoutOdsWriter``         ``ods``     ``application/vnd.oasis.opendocument.spreadsheet``
``PhpSpreadsheetOdsWriter``    ``ods``     ``application/vnd.oasis.opendocument.spreadsheet``
``XmlExcelWriter``             (untyped)
``SitemapWriter``              (untyped)
``GsaFeedWriter``              (untyped)
``InMemoryWriter``             (untyped)
=============================  ==========  ===================================================================

``FormattedBoolWriter`` is not a format of its own but changes the values for
another writer (see `Yes and No Instead of Booleans`_).

.. _outputs-columns:

Rows and Columns
----------------

The tabular writers (CSV, XLS, XLSX, ODS and Excel XML) take their columns
from the keys of the first row, which also make the header line. They write
each value of a later row in the column of its key, whatever the order of the
keys. A later row may lack a key, its cell stays empty. A key that the first
row does not have throws a
``Vivace\Exporter\Exception\InvalidDataFormatException``: the header line is
written already, so the value would have no column. This happens for example
with an XML source whose first record lacks an optional element, or with
chained sources whose rows have different keys (see
:doc:`/reference/sources`). Make sure that the first row has all keys.

The JSON and XML writers write each row with its own keys.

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
the line ending of each row and of the header line; line breaks inside a value
stay as they are. The delimiter and the enclosure must be exactly one
character, the escape character one character or an empty string; otherwise
the constructor throws a
``Vivace\Exporter\Exception\InvalidDataFormatException``. ``withBom`` starts
the file with a UTF-8 byte order mark.

The writer doubles an enclosure inside a value (``"`` becomes ``""``), except
after the escape character: with the default ``\``, the value ``say \"hi\"``
becomes ``"say \"hi\""``, which a program that follows RFC 4180 does not read
back as the original value. With an empty escape
character (``escape: ''``), the writer doubles every enclosure and writes CSV
as RFC 4180 describes it. Use it for values that may contain a backslash, such
as JSON or Windows paths.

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

The default element names are ``datas`` and ``data``. A key that is not a
valid XML element name becomes one: each character other than a letter, a
digit, ``_``, ``.`` and ``-`` becomes ``_``, and a name that does not start
with a letter or ``_`` gets a ``_`` in front. So ``Created At`` becomes
``Created_At``, and the key ``0`` of a list becomes ``_0``. Valid names, also
those with letters such as ``é``, stay as they are. A value that contains
``]]>`` is split into two CDATA sections, so that it reads back unchanged. The
values must be scalars or ``null``; an array or an object throws an exception.

XLS
---

``XlsWriter`` writes an HTML table that Microsoft Excel opens as a
spreadsheet. It needs no further package::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Writer\XlsWriter;

    $writer = new XlsWriter('customers.xls', showHeaders: true);

The writer escapes the keys and the values for HTML, so a value such as
``<b>Sale</b>`` appears as this text in its cell. An array or an object
without ``__toString()`` throws a
``Vivace\Exporter\Exception\InvalidDataFormatException``.

XLSX
----

Two writers write a real Excel workbook, each with another library:

* ``XlsxWriter`` uses `PhpSpreadsheet`_, which you install with
  ``composer require phpoffice/phpspreadsheet``. It keeps the whole workbook
  in memory until ``close()`` saves it, about 0.7 KB per cell;
* ``OpenSpoutXlsxWriter`` uses `OpenSpout`_, which you install with
  ``composer require openspout/openspout``. It keeps only the current row in
  memory and writes the others to a temporary file, so it exports any number
  of rows with little memory, and several times faster (see
  `Large Exports with OpenSpout`_).

Their first three arguments are the same, so changing the library means
changing the class name::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Writer\OpenSpoutXlsxWriter;
    use Vivace\Exporter\Writer\XlsxWriter;

    $writer = new XlsxWriter('customers.xlsx', showHeaders: true, showFilters: true);

    $writer = new OpenSpoutXlsxWriter('customers.xlsx', showHeaders: true, showFilters: true);

With ``showHeaders`` and ``showFilters`` (both default ``true``), the header
line gets filter buttons. Both writers name the sheet ``Worksheet`` and create
the same cells (see `Spreadsheet Cells`_).

ODS
---

Two writers write an OpenDocument spreadsheet, the format of LibreOffice:

* ``OpenSpoutOdsWriter`` uses OpenSpout, with little memory for any number of
  rows;
* ``PhpSpreadsheetOdsWriter`` uses PhpSpreadsheet and keeps the whole
  spreadsheet in memory. It needs PhpSpreadsheet 5.10 or later, because older
  versions write a date to ODS as a number; with an older version, its
  constructor throws a ``\LogicException``.

They take the same arguments as the XLSX writers::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Writer\OpenSpoutOdsWriter;
    use Vivace\Exporter\Writer\PhpSpreadsheetOdsWriter;

    $writer = new OpenSpoutOdsWriter('customers.ods', showHeaders: true, showFilters: true);

    $writer = new PhpSpreadsheetOdsWriter('customers.ods', showHeaders: true, showFilters: true);

Spreadsheet Cells
-----------------

All XLSX and ODS writers create the same cells, whatever library they use:

===========================================  =============================================
Value                                        Cell
===========================================  =============================================
``null``, ``''``                             empty
``true``, ``false``                          boolean
integer, float                               number
``NAN``, ``INF``, ``-INF``                   the text ``NAN``, ``INF`` or ``-INF``
``\DateTimeInterface``                       date
string in the format ``D, d M Y H:i:s O``    date
any other string, ``\Stringable``            text
array, any other object                      ``InvalidDataFormatException``
===========================================  =============================================

A text is never a formula and never a number: ``=1+2`` stays the text
``=1+2``, and so does a decimal of Doctrine such as ``249.00``. Spreadsheet
applications cannot store ``NAN`` and infinity as numbers, so these values
become the texts PHP writes for them. A cell holds at most 32,767 characters;
the writers cut longer texts.

A float gets as many significant digits as the ``precision`` setting of PHP
allows, 14 by default, so ``1/3`` becomes ``0.33333333333333``. PhpSpreadsheet
keeps more digits of some floats: ``1234567.123456789`` stays as it is, where
OpenSpout writes ``1234567.1234568``. With ``ini_set('precision', '-1')``
before the export, PHP writes every float in the shortest form that reads back
as the same number.

The format ``D, d M Y H:i:s O`` of a date in a string, such as
``Fri, 04 Dec 2026 09:20:00 +0000``, is the format ``'r'`` that the Doctrine
ORM source uses by default. A date keeps its time: ``10:30`` in the time zone
of the value is ``10:30`` in the cell, in winter and in summer and in any time
zone. In XLSX, date cells have the format ``dd/mm/yyyy hh:mm:ss``. In ODS,
``PhpSpreadsheetOdsWriter`` gives them a format of PhpSpreadsheet with the
date, the hours and the minutes. The files of ``OpenSpoutOdsWriter`` have no
date format, so LibreOffice and other applications show a date cell in their
default format for a date and a time.

Dates before 1900 are a limit: Excel knows no earlier dates, and neither does
PhpSpreadsheet, which follows Excel (see `Excel Anomalies`_). Excel shows such
a date in an XLSX file as ``#####``, and ``PhpSpreadsheetOdsWriter`` writes a
wrong date, for example 1920 instead of 1850. ``OpenSpoutOdsWriter`` writes
them correctly; use it for data with such dates.

Large Exports with OpenSpout
----------------------------

The OpenSpout writers write the rows to files in a temporary directory, which
``close()`` zips and copies to the target. Each export gets a directory of its
own with a random name and the permissions ``0700``. ``close()`` removes it,
and so do the next ``open()`` and the destruction of the writer after an
error; a directory that is left over at the end of the PHP process is removed
then.

By default, the directory is in the temporary directory of the system
(``sys_get_temp_dir()``). With ten columns of mixed values, an export needs
about 0.5 KB per row for XLSX and 1.6 KB for ODS there until ``close()``, plus
the zip file: 500,000 rows take about 260 MB or 800 MB. If the temporary
directory of the system is small, or a ``tmpfs`` that keeps its files in
memory, pass another directory::

    // src/Export/OrderExport.php
    use Vivace\Exporter\Writer\OpenSpoutXlsxWriter;

    $writer = new OpenSpoutXlsxWriter('orders.xlsx', temporaryDirectory: '/var/tmp/exports');

The zip file is complete only at the end, so the target gets the file in
``close()``, all at once. If the target takes only a part of it, for example
because the disk is full, ``close()`` throws a
``Vivace\Exporter\Exception\RuntimeException`` instead of leaving a file that
looks complete.

OpenSpout needs the ``zip`` extension of PHP; the constructor of the writers
throws a ``\LogicException`` without it or without the package.

Excel XML
---------

``XmlExcelWriter`` writes a spreadsheet in the XML format of Microsoft Excel
2003 (SpreadsheetML). Its third argument sets the cell types: a type for all
columns (such as ``'Number'`` or ``'String'``), an array per column name, or
``null`` (the default) to guess the type of each value: ``Number`` for
integers, floats and numeric strings, ``Boolean`` for booleans and ``String``
for all others::

    // src/Export/ProductExport.php
    use Vivace\Exporter\Writer\XmlExcelWriter;

    $writer = new XmlExcelWriter('products.xml', true, ['ean' => 'String', 'price' => 'Number']);

``null`` gives an empty cell, also in a column with a given type such as
``Number``. An array or an object without ``__toString()`` throws a
``Vivace\Exporter\Exception\InvalidDataFormatException``.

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

    $writer = new SitemapWriter('public/sitemaps', 'products', baseUrl: 'https://shop.example.com/sitemaps');
    Handler::create($source, $writer)->export();

The writer names its files after the group name of the second argument
(``sitemap_products_00001.xml``) and starts a new file after 50,000 URLs or 10
MB. ``close()`` then writes the sitemap index ``sitemap_products.xml``, which
lists these files with ``baseUrl``, the public URL of the directory, in front
of their names. Without a group name, the files are ``sitemap_00001.xml`` and
so on, and the index is ``sitemap.xml``. The index lists only the files of its
own writer, not those of other groups in the same directory. ``open()``
removes the files of a previous export with the same group name, so a smaller
export leaves no outdated file behind; other files of the directory stay.

Writing the index without a base URL is deprecated since 1.1 and will throw an
exception in 2.0: pass the base URL, or pass ``false`` as the fourth argument
(``autoIndex``) to write no index. For one index of several groups, disable
the automatic index of their writers and write the index yourself after the
exports::

    // src/Sitemap/SitemapIndex.php
    use Vivace\Exporter\Writer\SitemapWriter;

    SitemapWriter::generateSitemapIndex(
        'public/sitemaps',
        'https://shop.example.com/sitemaps',
        'sitemap_*.xml',
        'sitemap.xml',
    );

``generateSitemapIndex()`` writes the index ``sitemap.xml``, which lists all
files of the directory matching the pattern, with the base URL of the second
argument. With the automatic index disabled, the pattern ``sitemap_*.xml``
matches no index of a group.

The writer escapes the values for XML, so a URL with a query string such as
``?page=2&sort=price`` is fine. A single value, such as a URL or the title of
an image, that is an array or an object without ``__toString()`` throws a
``Vivace\Exporter\Exception\InvalidDataFormatException``.

For image and video sitemaps, list ``image`` or ``video`` in the third argument
to declare their XML namespaces. A row of type ``image`` has a list of images;
a URL may have up to 1,000 images, and the writer keeps the first 1,000 of a
longer list. A row of type ``video`` has an array with the properties of the
video. These rows have no ``lastmod``, ``changefreq`` or ``priority``::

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
feed type (``full``, ``incremental`` or ``metadata-and-url``). Like the sitemap
writer, it escapes the values for XML, and a value that is an array or an
object without ``__toString()`` throws a
``Vivace\Exporter\Exception\InvalidDataFormatException``.

In Memory
---------

``InMemoryWriter`` keeps the rows in an array that ``getElements()`` returns,
for example in tests. The rows stay available after ``close()``; the next
``open()`` starts with an empty array.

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
the writer to the exporter service, see :doc:`/reference/symfony`. The
exporter service uses the same writer for every export of its format, so
``open()`` must start a new export and reset what the writer keeps of the
previous one, such as a row counter. The ``TsvWriter`` above gets this from the
CSV writer.

.. _`PhpSpreadsheet`: https://phpspreadsheet.readthedocs.io/
.. _`OpenSpout`: https://github.com/openspout/openspout
.. _`Excel Anomalies`: https://phpspreadsheet.readthedocs.io/en/latest/topics/Excel%20Anomalies/
