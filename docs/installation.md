# Installation

This is an unofficial community package. Start Elasticsearch 8.19+ first and make sure it answers on the host you will put in `.env`, for example `http://localhost:9200`. Composer installs the PHP client, not the Elasticsearch server.

```bash
composer require mozzar/codeigniter4-elasticsearch
```

Publish the application config:

```bash
php spark publish --namespace "Mozzar\\Elasticsearch"
```

This copies `app/Config/Elasticsearch.php` if the file does not already exist.

Keep credentials in `.env`. Do not commit secrets.

```ini
elasticsearch.connections.main.hosts.0 = http://localhost:9200
elasticsearch.connections.main.username =
elasticsearch.connections.main.password =
elasticsearch.connections.main.apiKey =
```

The package discovers Spark commands and CodeIgniter services automatically.

After publishing the config, create a CodeIgniter migration with `ElasticsearchTrait`, run `php spark migrate`, and add a searchable model. The [home page](index.md) has the full application flow.
