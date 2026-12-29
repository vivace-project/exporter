Getting Started
===============

An export has three parts:

* a **source** provides the rows. It is any PHP ``\Iterator`` whose values are
  arrays, one array per row, with the column names as keys. The package has
  sources for arrays, files, database queries and more (see :doc:`/reference/sources`);
* a **writer** writes the rows in one format to a file or a stream. It
  implements ``Vivace\Exporter\Writer\WriterInterface`` (see :doc:`/reference/outputs`);
* the **handler** ``Vivace\Exporter\Handler`` connects them: it opens the
  writer, passes it every row of the source and closes it.

A First Export
--------------

The following script writes two customers to a CSV file::

    // export-customers.php
    use Vivace\Exporter\Handler;
    use Vivace\Exporter\Source\ArraySourceIterator;
    use Vivace\Exporter\Writer\CsvWriter;

    require __DIR__.'/vendor/autoload.php';

    $source = new ArraySourceIterator([
        ['number' => 'C-1001', 'name' => 'Huber Bakery', 'city' => 'Bern'],
        ['number' => 'C-1002', 'name' => 'Meier Cycles', 'city' => 'Thun'],
    ]);

    Handler::create($source, new CsvWriter('customers.csv'))->export();

The file ``customers.csv`` starts with a header line made of the keys of the
first row:

.. code-block:: text

    number,name,city
    C-1001,"Huber Bakery",Bern
    C-1002,"Meier Cycles",Thun

To use another format, change the writer. ``new JsonWriter('customers.json')``
(``Vivace\Exporter\Writer\JsonWriter``) writes the same rows as a JSON array of
objects.

Files and Streams
-----------------

The first argument of the file writers is a file name or a PHP stream. They
refuse to overwrite an existing file: their constructor throws an exception
when the file exists already. With ``php://output``, a writer sends the export
directly to the output, for example as the body of an HTTP response. In a
Symfony application, the exporter service does this for you (see
:doc:`/reference/symfony`).

The sitemap and GSA feed writers are different: they write a set of files into
a directory.

Memory
------

The handler reads one row from the source and passes it to the writer before
it reads the next, and most writers write each row right away. The writers of
OpenSpout keep only the current row in memory and write the others to a
temporary file, which ``close()`` copies to the target. Two parts keep more in
memory:

* ``XlsxWriter`` and ``PhpSpreadsheetOdsWriter`` build the whole spreadsheet
  in memory with PhpSpreadsheet and save it when the export is finished; for
  large exports, use ``OpenSpoutXlsxWriter`` or ``OpenSpoutOdsWriter`` (see
  :doc:`/reference/outputs`);
* the Doctrine ORM source keeps the objects it has read in the entity manager
  until it clears it, every 100 rows by default (see :doc:`/reference/sources`).

.. tip::

    A writer can run several exports, one after the other: ``open()`` starts
    a new export and forgets the state of the previous one, for example
    whether it has written the header line already. The exporter service of
    the Symfony integration uses its writers like this. A writer with a file
    name writes every export to the same file, so the next export replaces
    the file of the previous one.
