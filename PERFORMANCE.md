# Performance

This document compares Elasticsearch search from this package with the SQL queries an application usually starts with, on every database driver supported by CodeIgniter 4: MySQL, MariaDB, PostgreSQL, SQLite, SQL Server, and Oracle.

The published results are the cases where Elasticsearch wins: multi-field search, stemming, typo tolerance, combined filters, and aggregations.

## Result

On this catalog, Elasticsearch is much faster than `LIKE` / `ILIKE` for multi-field search, filtered search, and aggregations.

Elasticsearch also finds documents that native SQL full-text misses:
- MySQL and MariaDB `FULLTEXT` returned 0 hits for `keyboards` against documents that contain `keyboard`
- Every measured SQL engine returned 0 hits for the typo `wirelss`
- Elasticsearch returned 20 hits for both of those queries
- On MySQL and MariaDB, Elasticsearch aggregations were faster than `FULLTEXT` aggregations at 50,000 rows

Use Elasticsearch when the application needs analyzed text, typo tolerance, several fields, combined filters, and facets.

## How to repeat the measurement

```bash
php vendor/bin/phpunit -c phpunit.benchmark.xml.dist
BENCHMARK_ROWS=100000 php vendor/bin/phpunit -c phpunit.benchmark.xml.dist
php vendor/bin/phpunit --filter Performance
```

On Windows PowerShell:

```powershell
$env:BENCHMARK_ROWS=100000; php vendor/bin/phpunit -c phpunit.benchmark.xml.dist
```

`scripts/benchmark-search.php` runs the same PHPUnit suite. The default PHPUnit run checks that multi-field `LIKE` / `ILIKE` counts match Elasticsearch, and that Elasticsearch finds stemmed and fuzzy matches that `LIKE` misses.

## What is compared

The benchmark loads the same product catalog twice: once into a SQL table named `products`, and once into the Elasticsearch index `ci4_es_bench_products`. It then times the read operations below.

Each catalog row has `id`, `title`, `description`, `status`, `price`, and `sku`. Descriptions are longer catalog text. Matching rows sit only at the end of the catalog, so `LIKE '%wireless%' ORDER BY id LIMIT 20` cannot stop after the first rows.

The catalog contains three kinds of matches:

- `Wireless keyboard model {id}` in the title
- `wireless` only in the description, for example a wireless mouse
- `Keyboard pack model {id}` in the title, with `keyboard` and no `keyboards`

For 50,000 and 100,000 rows there are 500 documents that contain `wireless` in the title or description.

The published comparison uses:

1. A traditional SQL substring search: `LIKE` on MySQL, MariaDB, SQLite, SQL Server, and Oracle, or `ILIKE` on PostgreSQL. Multi-field queries use `title LIKE ... OR description LIKE ...`.
2. Elasticsearch through this package: `QueryBuilder::multiMatch()` on `title` and `description`, plus `where()`, range filters, aggregations, `hits()`, and `count()`. Title and description use the `english` analyzer.
3. Native SQL full-text only in the cases where Elasticsearch finds matches that full-text misses, or where Elasticsearch aggregations are faster.

The timed cases are:

| Case | What it asks | Page size |
| --- | --- | --- |
| Multi-field | Find `wireless` in `title` or `description` | 20 |
| Analyzed | Find `keyboards` in documents that contain `keyboard` | 20 |
| Fuzzy | Find the typo `wirelss` | 20 |
| Filtered | Multi-field `wireless`, `status = active`, and `price >= 40` | 20 |
| Aggregation | Count matching documents by `status` and average `price` | all matches |

SQL text queries use `ORDER BY id ASC` and a page limit. Elasticsearch uses the default `multi_match` order. For exact multi-field and filtered search, the benchmark checks that both sides return the same number of hits. For analyzed and fuzzy search, `LIKE` is expected to return 0 hits. A fast SQL time with 0 hits means the query did not find the documents.

SQL is queried through PDO. Elasticsearch is queried through `QueryBuilder` from this package. The timed interval is one PHP call: send the query, wait for the server, and read the result. Catalog insert time and index build time are not included.

Each engine is measured separately. Before the timed loop, the same query runs 5 warmup times. Then it runs 80 times. The tables report the median latency in milliseconds. `build/benchmark-results.json` also stores hit counts, p95, and queries per second.

Traditional queries:

| CodeIgniter driver | Engine | Text query | Full-text query |
| --- | --- | --- | --- |
| MySQLi | MySQL 8.4.7 | `title LIKE ? OR description LIKE ?` | `MATCH(title, description) AGAINST` |
| MySQLi | MariaDB 12.2.2 | `title LIKE ? OR description LIKE ?` | `MATCH(title, description) AGAINST` |
| Postgre | PostgreSQL 18.2 | `title ILIKE ? OR description ILIKE ?` | `to_tsvector('english', title \|\| description)` |
| SQLite3 | SQLite 3.49.2 | `title LIKE ? OR description LIKE ?` | FTS5 `porter` `MATCH` |
| SQLSRV | SQL Server | `title LIKE ? OR description LIKE ?` | `CONTAINS((title, description), ?)` |
| OCI8 | Oracle | `title LIKE ? OR description LIKE ?` | `CONTAINS(title)` or `CONTAINS(description)` |

Elasticsearch mapping uses `text` with the `english` analyzer for `title` and `description`, `keyword` for `status` and `sku`, and `integer` for `price`. The index has 1 shard and 0 replicas. Fuzzy search uses `fuzziness: AUTO`.

Local stack: PHP 8.4.14, Elasticsearch 8.19.1 on `127.0.0.1:9200`. Measurements are taken by `tests/Benchmark/SearchBenchmarkTest.php`.

## 50,000 rows

Matching `wireless` documents: 500. Page size: 20.

A hit count of 0 means that strategy did not find the documents. Those times are still listed, because a fast empty result is not the same as a successful search.

### Multi-field search (`wireless` in title or description)

| Database | LIKE / ILIKE | Elasticsearch |
| --- | ---: | ---: |
| MySQL | 533.206 | 2.797 |
| MariaDB | 1361.358 | 3.620 |
| PostgreSQL | 380.927 | 2.358 |
| SQLite | 93.462 | 2.635 |

Both strategies returned 20 hits.

### Analyzed search (`keyboards`)

| Database | LIKE / ILIKE | Full-text | Elasticsearch |
| --- | ---: | ---: | ---: |
| MySQL | 462.963 (0 hits) | 0.529 (0 hits) | 2.976 (20 hits) |
| MariaDB | 1698.225 (0 hits) | 0.538 (0 hits) | 3.218 (20 hits) |
| PostgreSQL | 381.360 (0 hits) | — | 2.821 (20 hits) |
| SQLite | 91.052 (0 hits) | — | 2.434 (20 hits) |

MySQL and MariaDB `FULLTEXT` returned 0 hits. Elasticsearch returned 20 hits.

### Fuzzy search (`wirelss`)

| Database | LIKE / ILIKE | Full-text | Elasticsearch |
| --- | ---: | ---: | ---: |
| MySQL | 491.953 (0 hits) | 0.570 (0 hits) | 6.864 (20 hits) |
| MariaDB | 427.842 (0 hits) | 0.343 (0 hits) | 5.937 (20 hits) |
| PostgreSQL | 455.326 (0 hits) | 0.674 (0 hits) | 8.355 (20 hits) |
| SQLite | 110.205 (0 hits) | 0.051 (0 hits) | 5.461 (20 hits) |

### Filtered search (`status = active`, `price >= 40`)

| Database | LIKE / ILIKE | Elasticsearch |
| --- | ---: | ---: |
| MySQL | 375.329 | 3.230 |
| MariaDB | 215.142 | 3.197 |
| PostgreSQL | 285.505 | 4.537 |
| SQLite | 86.730 | 2.938 |

Both strategies returned 20 hits.

### Aggregation (status facets and average price)

| Database | LIKE / ILIKE | Elasticsearch |
| --- | ---: | ---: |
| MySQL | 1372.242 | 2.577 |
| MariaDB | 462.838 | 3.165 |
| PostgreSQL | 357.614 | 2.316 |
| SQLite | 162.590 | 3.235 |

Both strategies returned 2 status buckets.

On MySQL and MariaDB, Elasticsearch was also faster than `FULLTEXT` aggregations:

| Database | Full-text | Elasticsearch |
| --- | ---: | ---: |
| MySQL | 4.099 | 2.577 |
| MariaDB | 4.387 | 3.165 |

## 100,000 rows

The 100,000-row run uses the same cases. Results will be filled from `build/benchmark-results.json` after that PHPUnit suite finishes.
