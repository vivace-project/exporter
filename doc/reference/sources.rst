Sources
=======

A source is any PHP ``\Iterator`` whose values are arrays: one array per row,
with the column names as keys. The handler and the exporter service accept
every such iterator, so you can also use your own (see `Custom Sources`_). The
package provides the following sources, all in the ``Vivace\Exporter\Source``
namespace.

Arrays and Iterators
--------------------

``ArraySourceIterator`` exports the rows of a PHP array::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Source\ArraySourceIterator;

    $source = new ArraySourceIterator([
        ['number' => 'C-1001', 'name' => 'Huber Bakery'],
        ['number' => 'C-1002', 'name' => 'Meier Cycles'],
    ]);

``IteratorSourceIterator`` wraps any ``\Iterator`` that yields arrays.
``IteratorCallbackSourceIterator`` does the same and passes each row through a
closure first, which returns the row to export::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Source\IteratorCallbackSourceIterator;

    $source = new IteratorCallbackSourceIterator(
        new \ArrayIterator($rows),
        static fn (array $row): array => ['name' => mb_strtoupper($row['name'])] + $row,
    );

A generator is an iterator as well and often the shortest way to write a
source::

    // src/Export/CustomerExport.php
    $source = (static function () use ($customers): \Generator {
        foreach ($customers as $customer) {
            yield ['number' => $customer->getNumber(), 'name' => $customer->getName()];
        }
    })();

Files
-----

CSV
~~~

``CsvSourceIterator`` reads a CSV file. With ``hasHeaders`` (the default), the
first line holds the column names; without it, each row is a list::

    // src/Export/CustomerImport.php
    use Vivace\Exporter\Source\CsvSourceIterator;

    $source = new CsvSourceIterator(
        filename: 'customers.csv',
        delimiter: ',',
        enclosure: '"',
        escape: '\\',
        hasHeaders: true,
    );

XML
~~~

``XmlSourceIterator`` reads XML files as the XML writer writes them: a main
element that contains one element per row, whose child elements are the
columns. Their names become the keys of the row::

    // src/Export/CustomerImport.php
    use Vivace\Exporter\Source\XmlSourceIterator;

    // <customers><customer><number>C-1001</number>...</customer>...</customers>
    $source = new XmlSourceIterator('customers.xml', mainTag: 'customers', dataTag: 'customer');

The default element names are ``datas`` and ``data``, the defaults of the XML
writer.

Excel XML
~~~~~~~~~

``XmlExcelSourceIterator`` reads spreadsheets in the XML format of Microsoft
Excel 2003 (SpreadsheetML), as the Excel XML writer writes them. With
``hasHeaders`` (the default), the first row holds the column names::

    // src/Export/CustomerImport.php
    use Vivace\Exporter\Source\XmlExcelSourceIterator;

    $source = new XmlExcelSourceIterator('customers.xml', hasHeaders: true);

There is no source for XLSX files.

Databases
---------

Doctrine ORM
~~~~~~~~~~~~

``DoctrineORMQuerySourceIterator`` exports the objects of a Doctrine ORM query.
Its second argument lists the fields to export as property paths of the
`PropertyAccess component`_; a string key sets the column name, otherwise the
path is the column name::

    // src/Export/OrderExport.php
    use Vivace\Exporter\Source\DoctrineORMQuerySourceIterator;

    $query = $orderRepository->createQueryBuilder('o')
        ->orderBy('o.number')
        ->getQuery();

    $source = new DoctrineORMQuerySourceIterator($query, [
        'Number' => 'number',
        'Customer' => 'customer.name',
        'Status' => 'status',
        'Order date' => 'orderDate',
        'total',
    ]);

The source converts the values of the fields:

* ``\DateTimeInterface`` objects with the date format of the third argument
  (default ``'r'``, for example ``Fri, 04 Dec 2026 09:20:00 +0000``);
* ``\DateInterval`` objects to an ISO 8601 duration (``P1DT2H``);
* backed enums to their value, or to their name when the fifth argument
  (``useBackedEnumValue``) is ``false``; other enums to their name;
* arrays and other iterables to a list in brackets (``[a, b]``);
* objects with a ``__toString()`` method to that string, other objects to
  ``null``.

When a path runs into ``null`` (an order without customer in the example), the
column is empty. A path that does not exist throws an exception.

The fourth argument is the batch size (default ``100``)::

    // src/Export/OrderExport.php
    $source = new DoctrineORMQuerySourceIterator($query, $fields, 'Y-m-d H:i', 500);

.. caution::

    The source clears the entity manager to free memory: at the first row and
    then every batch size rows. This detaches all managed objects, also those
    of your application, and discards changes that are not flushed yet. Flush
    your changes before an export.

Doctrine DBAL
~~~~~~~~~~~~~

``DoctrineDBALConnectionSourceIterator`` runs an SQL query on a Doctrine DBAL
connection and exports its rows as they come::

    // src/Export/OrderExport.php
    use Vivace\Exporter\Source\DoctrineDBALConnectionSourceIterator;

    $source = new DoctrineDBALConnectionSourceIterator(
        $connection,
        'SELECT number, total FROM purchase_order WHERE total > ?',
        [100],
    );

PDO
~~~

``PDOStatementSourceIterator`` exports the rows of an executed
``\PDOStatement``. A statement can be read once, so this source cannot be
iterated a second time::

    // src/Export/OrderExport.php
    use Vivace\Exporter\Source\PDOStatementSourceIterator;

    $statement = $pdo->prepare('SELECT number, status FROM purchase_order');
    $statement->execute();

    $source = new PDOStatementSourceIterator($statement);

.. note::

    The package also contains ``DoctrineODMQuerySourceIterator`` for queries of
    the Doctrine MongoDB ODM. Vivace 1.0 does not test or support it.

Sitemap URLs
------------

``SymfonySitemapSourceIterator`` adds a ``url`` key to the rows of another
source, so that the :doc:`sitemap writer <outputs>` can use them. It generates
an absolute URL with the Symfony router from a route name and parameters. A
parameter whose key is also a key of the row takes its value from the row; rows
that have a ``url`` already keep it::

    // src/Sitemap/ProductSitemap.php
    use Vivace\Exporter\Source\ArraySourceIterator;
    use Vivace\Exporter\Source\SymfonySitemapSourceIterator;

    $source = new SymfonySitemapSourceIterator(
        new ArraySourceIterator([
            ['slug' => 'farmhouse-bread', 'lastmod' => '2026-12-01'],
            ['slug' => 'croissant', '_locale' => 'fr'],
        ]),
        $router,
        'product_show',
        ['_locale' => 'de', 'slug' => null],
    );

With a route ``/{_locale}/products/{slug}`` on the host ``shop.example.com``,
the first row gets the URL
``https://shop.example.com/de/products/farmhouse-bread``, the second one
``https://shop.example.com/fr/products/croissant``. List every route parameter
that comes from the rows in the last argument, as ``slug`` above.

Chaining Sources
----------------

``ChainSourceIterator`` exports the rows of several sources one after the
other::

    // src/Export/CustomerExport.php
    use Vivace\Exporter\Source\ChainSourceIterator;

    $source = new ChainSourceIterator([$customersFromDatabase, $customersFromFile]);
    $source->addSource($moreCustomers);

Custom Sources
--------------

Any class that implements ``\Iterator`` and returns an array from
``current()`` works as a source. To export objects with property paths like the
Doctrine ORM source, extend
``Vivace\Exporter\Source\AbstractPropertySourceIterator``: it converts the
values as described above, and your class only sets the ``$iterator`` property
in ``rewind()``::

    // src/Export/ObjectSourceIterator.php
    namespace App\Export;

    use Vivace\Exporter\Source\AbstractPropertySourceIterator;

    final class ObjectSourceIterator extends AbstractPropertySourceIterator
    {
        /**
         * @param list<object>  $objects
         * @param array<string> $fields
         */
        public function __construct(private array $objects, array $fields)
        {
            parent::__construct($fields);
        }

        public function rewind(): void
        {
            $this->iterator = new \ArrayIterator($this->objects);
            $this->iterator->rewind();
        }
    }

.. _`PropertyAccess component`: https://symfony.com/doc/current/components/property_access.html
