# Services

The package registers CodeIgniter services:

| Service | Returns |
| --- | --- |
| `elasticsearch` | Official Elasticsearch PHP client |
| `elasticsearchManager` | Lazy connection manager |
| `elasticsearchIndices` | Index manager |
| `elasticsearchTemplates` | Index template manager |
| `elasticsearchQuery` | Query builder |
| `elasticsearchBulk` | Bulk manager |
| `elasticsearchSerializer` | Document serializer |
| `elasticsearchOutbox` | Outbox repository |
| `elasticsearchSync` | Sync manager |
| `elasticsearchModelSynchronizer` | Model synchronizer |
| `elasticsearchObserver` | Model observer |
| `elasticsearchModels` | Model resolver |
| `elasticsearchEvents` | Event dispatcher |

```php
$client = service('elasticsearch');
$client = service('elasticsearch', 'main');
$client = service('elasticsearch', 'secondary');
```

`service('elasticsearch')` returns the official client for the selected connection. Index, query, and bulk services accept the same optional connection name.
