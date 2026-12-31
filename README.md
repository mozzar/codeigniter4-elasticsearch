# CodeIgniter 4 Elasticsearch

[![License: MIT](https://img.shields.io/github/license/mozzar/codeigniter4-elasticsearch)](LICENSE)
[![Release](https://img.shields.io/github/v/release/mozzar/codeigniter4-elasticsearch?include_prereleases&label=release)](https://github.com/mozzar/codeigniter4-elasticsearch/releases)
[![PHP](https://img.shields.io/packagist/php-v/mozzar/codeigniter4-elasticsearch)](https://packagist.org/packages/mozzar/codeigniter4-elasticsearch)
[![Downloads](https://img.shields.io/packagist/dt/mozzar/codeigniter4-elasticsearch)](https://packagist.org/packages/mozzar/codeigniter4-elasticsearch)
[![Tests](https://img.shields.io/github/actions/workflow/status/mozzar/codeigniter4-elasticsearch/tests.yml?label=tests)](https://github.com/mozzar/codeigniter4-elasticsearch/actions/workflows/tests.yml)
[![Docs](https://img.shields.io/badge/docs-online-blue)](https://mozzar.github.io/codeigniter4-elasticsearch/)
[![Status](https://img.shields.io/badge/status-pre--release-orange)](https://github.com/mozzar/codeigniter4-elasticsearch)

Unofficial Elasticsearch integration for CodeIgniter 4. This is not an official CodeIgniter package.

Elasticsearch still runs as its own server. This library is the CodeIgniter side: config, searchable models, queries, and keeping the index in sync with your database.

## Requirements

- PHP 8.2+
- CodeIgniter 4.6+
- Elasticsearch 8.19+ running somewhere you can reach, for example `http://localhost:9200`

Composer pulls in the official PHP client. It does not install Elasticsearch.

## Installation

```bash
composer require mozzar/codeigniter4-elasticsearch
php spark publish --namespace "Mozzar\\Elasticsearch"
```

That copies `app/Config/Elasticsearch.php` if the file is not already there. Spark commands and services are picked up automatically.

Put the connection details in `.env`:

```ini
elasticsearch.default = main
elasticsearch.defaultIndex = products
elasticsearch.connections.main.hosts.0 = http://localhost:9200
elasticsearch.connections.main.username =
elasticsearch.connections.main.password =
elasticsearch.connections.main.apiKey =
```

## Quick start

Create the SQL table and the Elasticsearch index in a normal CodeIgniter migration:

```bash
php spark elasticsearch:make-migration CreateProductsIndex
php spark migrate
```

```php
<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use Mozzar\Elasticsearch\Database\ElasticsearchTrait;
use Mozzar\Elasticsearch\Index\IndexDefinition;
use Mozzar\Elasticsearch\Index\IndexMapping;

class CreateProductsIndex extends Migration
{
    use ElasticsearchTrait;

    public function up()
    {
        $this->forge->addField([
            'id'     => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'title'  => ['type' => 'VARCHAR', 'constraint' => 191],
            'status' => ['type' => 'VARCHAR', 'constraint' => 32],
            'price'  => ['type' => 'INT', 'constraint' => 11],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('products');

        $this->addElasticIndex(
            (new IndexDefinition('products'))
                ->settings(['number_of_shards' => 1, 'number_of_replicas' => 0])
                ->mapping(
                    (new IndexMapping())
                        ->add('title', ['type' => 'text'])
                        ->add('status', ['type' => 'keyword'])
                        ->add('price', ['type' => 'integer']),
                ),
        );
    }

    public function down()
    {
        $this->dropElasticIndex('products');
        $this->forge->dropTable('products');
    }
}
```

Then point a model at that index:

```php
<?php

namespace App\Models;

use Mozzar\Elasticsearch\Model\ElasticsearchModel;

class ProductModel extends ElasticsearchModel
{
    protected $table         = 'products';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['title', 'status', 'price'];

    public string $elasticsearchIndex = 'products';
    public array $elasticsearchFields = ['title', 'status'];
}
```

Saving or deleting a row updates Elasticsearch as well. Search from the model, or use the query builder:

```php
model(ProductModel::class)->insert([
    'title'  => 'Wireless keyboard',
    'status' => 'active',
    'price'  => 45,
]);

$hits = model(ProductModel::class)->search('keyboard');

$hits = service('elasticsearchQuery')
    ->index('products')
    ->match('title', 'keyboard')
    ->where('status', 'active')
    ->hits();
```

If Elasticsearch is down when you save, the change stays in `elasticsearch_outbox` and you can retry it later:

```bash
php spark elasticsearch:sync-status
php spark elasticsearch:sync-models --retry
php spark elasticsearch:reindex "App\\Models\\ProductModel"
```

## Docs

The same notes are published at [mozzar.github.io/codeigniter4-elasticsearch](https://mozzar.github.io/codeigniter4-elasticsearch/).

- [Installation](docs/installation.md)
- [Configuration](docs/configuration.md)
- [Services](docs/services.md)
- [Indices](docs/indices.md)
- [Migrations](docs/migrations.md)
- [Query builder](docs/query.md)
- [Bulk API](docs/bulk.md)
- [Models](docs/models.md)
- [Commands](docs/commands.md)
- [Events](docs/events.md)
- [Performance](PERFORMANCE.md)

## Tests

```bash
composer test
```

Benchmarks live in a separate suite: `composer benchmark`.

## Contributing

Suggestions, bugs, and other feedback are welcome as issues. Pull requests with fixes are welcome too. See [CONTRIBUTING.md](CONTRIBUTING.md).

If this package helps you, a GitHub star is appreciated.

## License

MIT
