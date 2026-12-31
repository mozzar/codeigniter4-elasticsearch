# CLI commands

The package registers Spark commands automatically.

```bash
php spark elasticsearch:create-index products
php spark elasticsearch:delete-index products
php spark elasticsearch:clear-index products
php spark elasticsearch:reindex "App\\Models\\ProductModel" --fresh --connection main
php spark elasticsearch:sync-models --connection main
php spark elasticsearch:sync-status
php spark elasticsearch:make-migration CreateProductsIndex
php spark migrate
php spark migrate:status
php spark migrate:rollback
```

`elasticsearch:sync-models` uses `sync.models` from the config when no model argument is given. It also processes pending outbox operations. Use `--retry` to retry failed items. Use `--connection` to select a named Elasticsearch connection.

`elasticsearch:reindex --fresh` recreates the target index and keeps the current mapping, settings, and aliases. `--connection` applies both to index recreation and to model synchronization.

Index changes run with CodeIgniter `make:migration`, `migrate`, `migrate:status`, and `migrate:rollback`. See [migrations.md](migrations.md).
