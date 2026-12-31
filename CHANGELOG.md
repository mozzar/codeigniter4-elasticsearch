# Changelog

## 0.0.1 - 2026-12-31

- Initial package skeleton, CI4 config, official Elasticsearch client factory, lazy multi-connection manager, and `service('elasticsearch')`.
- Added index definitions, mappings, index manager, and index templates.
- Added `service('elasticsearchIndices')` and `service('elasticsearchTemplates')`.
- Applied connection timeout to the official Elasticsearch client.
- Added query builder, search query, filters, and aggregations.
- Added bulk manager with batched index, create, update, and delete operations.
- Added `service('elasticsearchQuery')` and `service('elasticsearchBulk')`.
- Added searchable CI4 models with automatic insert, update, and delete synchronization.
- Added outbox storage, retry handling, and `service('elasticsearchSync')`.
- Added document serializer and model resolver.
- Added Spark commands for index management, reindexing, model sync, and outbox status.
- Added document and synchronization events.
- Added `php spark publish` support for `app/Config/Elasticsearch.php`.
- Documented installation, configuration, and services.
- Expanded unit tests for public package APIs.
- Extended ordinary CodeIgniter migrations with Elasticsearch helpers such as `addElasticIndex()` and `dropElasticIndex()`.
- Documented application setup, migrations, models, and Spark usage in the README.
- Added `PERFORMANCE.md` with the local search cases where Elasticsearch wins against MySQL, MariaDB, PostgreSQL, and SQLite, plus SQL Server and Oracle harness coverage.
- Released as unofficial package `mozzar/codeigniter4-elasticsearch` with namespace `Mozzar\Elasticsearch`.
- Documented that a running Elasticsearch 8.19+ server is required.
- Moved search benchmarks to the PHPUnit Benchmark suite and expanded unit and integration tests.
- Changed the performance suite to measure multi-field search, stemming, typos, combined filters, and aggregations.
- Allowed `QueryBuilder::multiMatch()` to pass extra options such as `fuzziness`.
- Reset exhausted outbox attempts in `retryFailed()` and requeued interrupted `processing` operations.
- Kept failed model writes in the outbox when `on_failure` is `outbox`.
- Recovered insert batch IDs and delete IDs for `where()->delete()` without resetting the model query builder.
- Used model connection and search fields in `SearchableTrait::search()`.
- Called `parent::initialize()` from `SearchableModel`.
- Resolved models through CodeIgniter `model()` when the helper exists.
- Restored query `size` after `QueryBuilder::first()` and added `QueryBuilder::should()`.
- Preserved mapping, settings, and aliases for `elasticsearch:reindex --fresh`.
- Passed `--connection` through reindex and sync-models into model synchronization.
- Sent bulk operations immediately when `bulk.enabled` is `false`.
- Applied `sslKey` only with `sslCert` and honored `sslVerification`.
- Returned a template-specific 404 message for missing index templates.
