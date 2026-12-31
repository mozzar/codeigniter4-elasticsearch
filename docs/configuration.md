# Configuration

The package config lives in `Mozzar\Elasticsearch\Config\Elasticsearch`. After publishing, override it in `app/Config/Elasticsearch.php`.

`elasticsearch.connections.main.hosts.0` must point to a running Elasticsearch 8.19+ server.

CodeIgniter reads matching environment variables automatically. Nested keys use dotted names:

```ini
elasticsearch.default = main
elasticsearch.defaultIndex = products
elasticsearch.connections.main.hosts.0 = http://localhost:9200
elasticsearch.connections.main.username =
elasticsearch.connections.main.password =
elasticsearch.connections.main.apiKey =
elasticsearch.connections.main.sslCert =
elasticsearch.connections.main.sslKey =
elasticsearch.connections.main.caBundle =
elasticsearch.connections.main.sslVerification = true
elasticsearch.connections.main.timeout = 30
elasticsearch.connections.main.retries = 2
elasticsearch.sync.enabled = true
elasticsearch.sync.mode = outbox
elasticsearch.bulk.enabled = true
elasticsearch.bulk.batch_size = 500
```

Connection options:

- `hosts` — one or more Elasticsearch URLs
- `username` / `password` — HTTP basic authentication
- `apiKey` — API key authentication; used before basic authentication when set
- `sslCert`, `sslKey`, `caBundle` — TLS files; `sslKey` is used only together with `sslCert`
- `sslVerification` — enable or disable TLS verification
- `timeout` — request and connect timeout in seconds
- `retries` — official client retry count

Sync options:

- `enabled`
- `mode` — `outbox` or `immediate`
- `auto_index`, `auto_update`, `auto_delete`
- `max_attempts`
- `on_failure` — `outbox`, `log`, or throw
- `outbox_table`
- `models` — model classes used by `elasticsearch:sync-models`

Bulk options:

- `enabled` — when `false`, each bulk operation is sent immediately
- `batch_size`

Index migrations use `Config\Migrations` and the CodeIgniter `migrations` table. See [migrations.md](migrations.md).

Add more named connections in the config class when you need a second cluster:

```php
public array $connections = [
    'main' => [
        'hosts' => ['http://localhost:9200'],
    ],
    'secondary' => [
        'hosts' => ['http://localhost:9201'],
    ],
];
```

Then request the raw client with `service('elasticsearch', 'secondary')`.
