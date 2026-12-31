# Models and synchronization

Extend `ElasticsearchModel` or use `SearchableTrait` on a CodeIgniter model.

```php
use Mozzar\Elasticsearch\Model\ElasticsearchModel;

class ProductModel extends ElasticsearchModel
{
    protected $table         = 'products';
    protected $allowedFields = ['title', 'status', 'price'];

    public string $elasticsearchIndex = 'products';
}
```

Inserts, updates, and deletes are synchronized automatically. `where()->delete()` and `insertBatch()` are included: delete callbacks capture matching IDs first without resetting the query builder, and batch inserts recover autoincrement IDs when CodeIgniter does not return them.

Set `elasticsearchConnection` to use a named connection. Set `elasticsearchFields` to search more than `title`. `search()` uses those fields with `multiMatch()`.

When you add `SearchableTrait` to a regular CodeIgniter model, call `initializeSearchable()` from `initialize()`:

```php
use CodeIgniter\Model;
use Mozzar\Elasticsearch\Model\SearchableTrait;

class ProductModel extends Model
{
    use SearchableTrait;

    protected $table = 'products';

    public string $elasticsearchIndex = 'products';
    public string $elasticsearchConnection = 'main';
    public array $elasticsearchFields = ['title', 'sku'];

    protected function initialize()
    {
        $this->initializeSearchable();
    }
}
```

```php
$id = model(ProductModel::class)->insert([
    'title'  => 'Guide',
    'status' => 'active',
    'price'  => 10,
]);

$hits = model(ProductModel::class)->search('Guide');
```

Default sync mode is `outbox`. Operations are stored in `elasticsearch_outbox` and processed immediately. `on_failure = outbox` keeps a failed write in the outbox and does not abort the model save. Failed items can be retried with `service('elasticsearchSync')->retryFailed()` or `php spark elasticsearch:sync-models --retry`.

See [commands.md](commands.md) and [events.md](events.md).
