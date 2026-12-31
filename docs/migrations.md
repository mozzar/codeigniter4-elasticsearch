# Index migrations

Index changes run inside ordinary CodeIgniter migrations. Create a file in `app/Database/Migrations`, extend `CodeIgniter\Database\Migration`, and add the Elasticsearch trait.

```bash
php spark make:migration CreateProductsIndex
php spark elasticsearch:make-migration CreateProductsIndex
php spark migrate
php spark migrate:status
php spark migrate:rollback
```

`php spark make:migration` creates a standard migration. `elasticsearch:make-migration` writes the same kind of file and adds the Elasticsearch helpers.

```php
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
            'id'    => ['type' => 'INT', 'auto_increment' => true],
            'title' => ['type' => 'VARCHAR', 'constraint' => 191],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('products');

        $this->addElasticIndex(
            (new IndexDefinition('products'))
                ->mapping((new IndexMapping())->add('title', ['type' => 'text']))
        );
    }

    public function down()
    {
        $this->dropElasticIndex('products');
        $this->forge->dropTable('products');
    }
}
```

Helpers added to the migration:

- `addElasticIndex()` creates an index, and skips creation when it already exists
- `dropElasticIndex()` deletes an index when it exists
- `addElasticFields()` updates the mapping of an existing index
- `elasticIndexExists()` checks the current index state
- `addElasticTemplate()` / `dropElasticTemplate()` manage index templates

`$this->forge` and `$this->db` stay available for SQL changes in the same file. Set `protected ?string $elasticsearch = 'secondary';` to use another connection. History stays in the CodeIgniter `migrations` table.

Adding a new field can be done in `up()` with `addElasticFields()`. Changing a field type usually requires a new index and a reindex in the migration.
