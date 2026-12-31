# Bulk API

Use `service('elasticsearchBulk')` to queue index, create, update, and delete operations.

```php
$bulk = service('elasticsearchBulk')->refresh();

$bulk->index(['title' => 'First'], '1', 'products')
    ->index(['title' => 'Second'], '2', 'products')
    ->update('1', ['title' => 'Updated'], 'products')
    ->delete('2', 'products')
    ->flush();
```

The manager flushes automatically when the configured `bulk.batch_size` is reached. Call `flush()` to send any remaining operations. Set `bulk.enabled` to `false` to send each operation immediately.
