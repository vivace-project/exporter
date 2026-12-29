# Changelog

The changes of `vivace-project/exporter` by release. The packages of Vivace Core are developed in
[vivace-project/core](https://github.com/vivace-project/core) and released together.

## 1.1.0

### Added

- Add the argument `$baseUrl` to `SitemapWriter::__construct()` for the locations in the sitemap index ([dab759c](https://github.com/vivace-project/core/commit/dab759ca0713f0bdfb830c730ed222bdd5d2b86c))
- Allow `null` as batch size of `DoctrineORMQuerySourceIterator` and `DoctrineODMQuerySourceIterator` to never clear the entity or document manager ([0a487e5](https://github.com/vivace-project/core/commit/0a487e5a9966b1b51f4c4bc35660608aba56a16b))
- Suggest `symfony/http-foundation`, `doctrine/orm` and `doctrine/dbal` for the features that need them ([bca496f](https://github.com/vivace-project/core/commit/bca496fcd92220d7560225c0d89aad65260c16b0))
- Add XLSX and ODS writers that stream with OpenSpout ([2d38736](https://github.com/vivace-project/core/commit/2d38736be89009e79e17300f990e2b1f120b16ae))
- Add PhpSpreadsheetOdsWriter sharing its code with XlsxWriter ([8faad14](https://github.com/vivace-project/core/commit/8faad143a89be21984abd7ebffd85dfc3825a3eb))
- Choose the library of the XLSX and ODS writers in the bundle ([333e25f](https://github.com/vivace-project/core/commit/333e25fa90850018161f6e27b3b90d5f388eb1ec))

### Changed

- Remove the sitemap files of a previous export of the same writer in `SitemapWriter::open()` ([dab759c](https://github.com/vivace-project/core/commit/dab759ca0713f0bdfb830c730ed222bdd5d2b86c))
- Cache the property paths in `AbstractPropertySourceIterator`, so that it reads the values of large exports faster ([c08f68f](https://github.com/vivace-project/core/commit/c08f68fcf1fa61f4f0e3315b095c97cd63b0f55e))
- Conflict with the versions of Symfony the bundle does not support ([7f7d0aa](https://github.com/vivace-project/core/commit/7f7d0aad659e8259c3455050e74721c3d1f62cc9))

### Deprecated

- Deprecate generating the sitemap index with `SitemapWriter` without a base URL, pass `$baseUrl` or disable the auto index ([dab759c](https://github.com/vivace-project/core/commit/dab759ca0713f0bdfb830c730ed222bdd5d2b86c))
- Deprecate `CsvWriterTerminate`, use the `$eol` argument of `fputcsv()` instead ([1f4d9dd](https://github.com/vivace-project/core/commit/1f4d9dda680f22b1807674874e9fb47e0ba91afd))
- Deprecate the `filename` options of the writers in the bundle configuration, only the default `php://output` works with the exporter service ([6017c84](https://github.com/vivace-project/core/commit/6017c84c343b7d49975a37507fba7ab9d533d028))
- Deprecate the option `writers.xml.show_headers` of the bundle configuration, which has no effect ([6017c84](https://github.com/vivace-project/core/commit/6017c84c343b7d49975a37507fba7ab9d533d028))

### Fixed

- Write the header row of CSV, XLS and XLSX, valid JSON and the rows of XLSX also when a writer is used for another export, for example in long-running processes ([9e42e2c](https://github.com/vivace-project/core/commit/9e42e2c51f7aa24a7b7b381fe7e79724f02bfc4c))
- Allow `SitemapWriter` and `GsaFeedWriter` to be opened again after `close()` ([9e42e2c](https://github.com/vivace-project/core/commit/9e42e2c51f7aa24a7b7b381fe7e79724f02bfc4c))
- Release the workbook of `XlsxWriter` in `close()` ([9e42e2c](https://github.com/vivace-project/core/commit/9e42e2c51f7aa24a7b7b381fe7e79724f02bfc4c))
- Keep the elements of `InMemoryWriter` after `close()` instead of throwing an error in `getElements()` ([33df8ea](https://github.com/vivace-project/core/commit/33df8ea7ddd51cfa98d827a0021657c56180a582))
- Keep the first 1000 images of a URL in `SitemapWriter` instead of the images after the 1000th ([7efc714](https://github.com/vivace-project/core/commit/7efc714a133e28eebe55fdd61dbe5c683f3b45a1))
- Fix the sitemap index of `SitemapWriter`, which was empty or referenced itself, and keep the index of a group from overwriting `sitemap.xml` ([dab759c](https://github.com/vivace-project/core/commit/dab759ca0713f0bdfb830c730ed222bdd5d2b86c))
- Escape the values of `SitemapWriter` and `GsaFeedWriter`, which wrote invalid XML for values with `&`, `<` or quotes, for example a URL with a query string ([3bd794b](https://github.com/vivace-project/core/commit/3bd794b35ecdda5fcfd5a78a94ab8f654d828418))
- Escape the values and column names of `XlsWriter`, which wrote broken markup for `&`, `<` and `>` ([90ae363](https://github.com/vivace-project/core/commit/90ae363146266928c5192e25d3dbb1f62a7c4345))
- Write valid XML in `XmlWriter` for keys that are not valid element names, for example with spaces, and for values that contain `]]>` ([3023f20](https://github.com/vivace-project/core/commit/3023f20528fcfed42f49062372124a491e5dd9da))
- Accept data with integer keys in `XmlWriter` ([3023f20](https://github.com/vivace-project/core/commit/3023f20528fcfed42f49062372124a491e5dd9da))
- Allow an empty escape character in `CsvWriter`, which RFC 4180 compliant CSV needs ([1eab1ae](https://github.com/vivace-project/core/commit/1eab1ae7fb3a40a19c66c9e61702453096d06c43))
- Throw `InvalidDataFormatException` instead of a `ValueError` in `CsvWriter` for an invalid delimiter when headers are enabled ([1eab1ae](https://github.com/vivace-project/core/commit/1eab1ae7fb3a40a19c66c9e61702453096d06c43))
- Reject invalid CSV delimiter, enclosure and escape characters in the bundle configuration ([1eab1ae](https://github.com/vivace-project/core/commit/1eab1ae7fb3a40a19c66c9e61702453096d06c43))
- Keep the line breaks inside values and avoid mixed line endings in `CsvWriter` with a custom line ending ([1f4d9dd](https://github.com/vivace-project/core/commit/1f4d9dda680f22b1807674874e9fb47e0ba91afd))
- Accept integer, float, boolean and null values and the headers of a list in `XmlExcelWriter`, which threw a `TypeError` ([4378e31](https://github.com/vivace-project/core/commit/4378e319a3bd49ed031e256c2c9d9f464518712c))
- Do not clear the entity or document manager of the application on the first exported row in `DoctrineORMQuerySourceIterator` and `DoctrineODMQuerySourceIterator`, which discarded changes not flushed yet ([0a487e5](https://github.com/vivace-project/core/commit/0a487e5a9966b1b51f4c4bc35660608aba56a16b))
- Throw an `InvalidArgumentException` for a batch size below 1 instead of a `DivisionByZeroError` ([0a487e5](https://github.com/vivace-project/core/commit/0a487e5a9966b1b51f4c4bc35660608aba56a16b))
- Map the values of `XmlSourceIterator` by element name, so that they stay in their columns when the elements of a row are in another order ([19e1bbb](https://github.com/vivace-project/core/commit/19e1bbbe5886487c8ea2d3aa9e6621f9a57d3522))
- Ignore the whitespace of indented files in `XmlExcelSourceIterator`, which was read as data and raised warnings ([30cc706](https://github.com/vivace-project/core/commit/30cc70690aeb1502e80969e9bebbced049fc22c7))
- Decode HTML entities only once in `XmlExcelSourceIterator` ([30cc706](https://github.com/vivace-project/core/commit/30cc70690aeb1502e80969e9bebbced049fc22c7))
- Allow calling `valid()` of `XmlSourceIterator` and `XmlExcelSourceIterator` again at the end, which threw a `TypeError` ([77d7d74](https://github.com/vivace-project/core/commit/77d7d74e9c101f22d2f1df9f9708194e4fdbb5ba))
- Do not call `xml_parser_free()`, which is deprecated on PHP 8.5 ([77d7d74](https://github.com/vivace-project/core/commit/77d7d74e9c101f22d2f1df9f9708194e4fdbb5ba))
- Write the values of `CsvWriter`, `XlsWriter`, `XlsxWriter` and `XmlExcelWriter` under the right header when the keys of a row are in another order or missing ([86c8b62](https://github.com/vivace-project/core/commit/86c8b62fff87404653dcdf9a98926014e9e783d7))
- Build a valid `Content-Disposition` header in `Exporter::getResponse()` for file names with quotes or non-ASCII characters ([a9445dc](https://github.com/vivace-project/core/commit/a9445dc3d70d763cdc3c9518532d93fdfa74167e))
- Rewind all sources of `ChainSourceIterator`, which returned no rows when it was iterated a second time ([a71e3f3](https://github.com/vivace-project/core/commit/a71e3f345c965413381b8d4fa45168f601e0e7a6))
- Start the keys of `DoctrineDBALConnectionSourceIterator` at 0 in every iteration; they started at 1 and kept increasing ([a5bb124](https://github.com/vivace-project/core/commit/a5bb1245748f6f5779206d65d7342b563037db69))
- Write `\DateTimeInterface` values as dates in `XlsxWriter` instead of throwing an exception ([b45b2c4](https://github.com/vivace-project/core/commit/b45b2c40d6292384430e2289485621c6585353b4))
- Export negative `DateInterval` values with a minus sign ([a6312cb](https://github.com/vivace-project/core/commit/a6312cb3c5a34198c50a3e089d4546abc54cf9a5))
- Reject unknown formats in `exporter.default_writers` instead of ignoring them ([2f81cf2](https://github.com/vivace-project/core/commit/2f81cf2b4f7b496a1dbdec8a52bff86cfd99084c))
- Explain the error when a default writer needs a package that is not installed ([2f81cf2](https://github.com/vivace-project/core/commit/2f81cf2b4f7b496a1dbdec8a52bff86cfd99084c))
- Replace `exporter.default_writers` of several configuration files instead of merging them ([2f81cf2](https://github.com/vivace-project/core/commit/2f81cf2b4f7b496a1dbdec8a52bff86cfd99084c))

### Documentation

- Bring the documentation in line with the fixed code ([7837d26](https://github.com/vivace-project/core/commit/7837d265f7807f9a1e599030543bfbd504e547df))

<!-- release:changelog dbd472a45344979c2de4324d5592160b95316407 -->

## 1.0.0

First release.

<!-- release:changelog 39cc53f65d83186c31920505e77f532cfd70327a -->
