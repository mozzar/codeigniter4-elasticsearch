# Query builder

Use `service('elasticsearchQuery')` to build search requests.

```php
$results = service('elasticsearchQuery')
    ->index('products')
    ->match('title', 'elasticsearch')
    ->should('title', 'guide')
    ->where('status', 'active')
    ->filter(static function ($filters): void {
        $filters->range('price', ['gte' => 10, 'lte' => 50]);
    })
    ->aggregations(static function ($aggs): void {
        $aggs->terms('by_status', 'status');
        $aggs->avg('avg_price', 'price');
    })
    ->orderBy('price', 'desc')
    ->limit(10)
    ->get();
```

Helpers:

- `hits()` returns documents with `_id` and `_score`
- `first()` returns the first document or `null` and restores the previous `size`
- `should()` adds a bool `should` match clause
- `count()` uses the Count API with the same query
