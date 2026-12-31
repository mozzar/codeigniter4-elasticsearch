# Index management

Use `service('elasticsearchIndices')` to manage indices on the default connection.

```php
$indices = service('elasticsearchIndices');

$indices->create(
    (new \Mozzar\Elasticsearch\Index\IndexDefinition('products'))
        ->settings(['number_of_shards' => 1, 'number_of_replicas' => 0])
        ->mapping(
            (new \Mozzar\Elasticsearch\Index\IndexMapping())
                ->add('title', ['type' => 'text'])
                ->add('sku', ['type' => 'keyword'])
        )
);

$indices->exists('products');
$indices->getMapping('products');
$indices->refresh('products');
$indices->recreate('products');
$indices->clear('products');
$indices->delete('products');
```

`recreate()` deletes and creates the index again while keeping mappings, writable settings, and aliases. `definition()` returns that snapshot as an `IndexDefinition`.

Templates are available through `service('elasticsearchTemplates')`. Missing templates raise `IndexNotFoundException` with the template name.

Versioned index changes are handled by migrations. See [migrations.md](migrations.md).
