# Events

The library triggers CodeIgniter events during document synchronization:

- `elasticsearch.document.indexed`
- `elasticsearch.document.updated`
- `elasticsearch.document.deleted`
- `elasticsearch.sync.completed`
- `elasticsearch.sync.failed`

```php
use CodeIgniter\Events\Events;
use Mozzar\Elasticsearch\Events\DocumentIndexed;

Events::on('elasticsearch.document.indexed', static function (DocumentIndexed $event): void {
    log_message('info', 'Indexed document {id}', [
        'id' => $event->operation->documentId,
    ]);
});
```
