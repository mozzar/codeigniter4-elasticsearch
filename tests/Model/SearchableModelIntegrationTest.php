<?php

declare(strict_types=1);

namespace Tests\Model;

use CodeIgniter\Events\Events;
use Config\Database;
use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Events\DocumentDeleted;
use Mozzar\Elasticsearch\Events\DocumentIndexed;
use Mozzar\Elasticsearch\Events\DocumentUpdated;
use Mozzar\Elasticsearch\Events\SyncCompleted;
use Mozzar\Elasticsearch\Config\Services;
use Mozzar\Elasticsearch\Index\IndexDefinition;
use Mozzar\Elasticsearch\Index\IndexManager;
use Mozzar\Elasticsearch\Index\IndexMapping;
use PHPUnit\Framework\TestCase;
use Tests\Support\Models\ProductModel;
use Throwable;

/**
 * @internal
 */
final class SearchableModelIntegrationTest extends TestCase
{
    private IndexManager $indices;

    private string $index = 'ci4_es_products';

    protected function setUp(): void
    {
        Services::resetElasticsearch();

        $client = (new ClientFactory())->create([
            'hosts'   => ['http://127.0.0.1:9200'],
            'retries' => 1,
            'timeout' => 30,
        ]);

        try {
            if (! $client->ping()->asBool()) {
                $this->markTestSkipped('Elasticsearch is not reachable on 127.0.0.1:9200.');
            }
        } catch (Throwable) {
            $this->markTestSkipped('Elasticsearch is not reachable on 127.0.0.1:9200.');
        }

        $db     = Database::connect('tests');
        $prefix = $db->getPrefix();
        $db->query('DROP TABLE IF EXISTS ' . $prefix . 'products');
        $db->query('CREATE TABLE ' . $prefix . 'products (id INTEGER PRIMARY KEY AUTOINCREMENT, title VARCHAR(191), status VARCHAR(32), price INTEGER)');

        $this->indices = new IndexManager($client);

        if ($this->indices->exists($this->index)) {
            $this->indices->delete($this->index);
        }

        $this->indices->create(
            (new IndexDefinition($this->index))
                ->settings(['number_of_shards' => 1, 'number_of_replicas' => 0])
                ->mapping(
                    (new IndexMapping())
                        ->add('title', ['type' => 'text'])
                        ->add('status', ['type' => 'keyword'])
                        ->add('price', ['type' => 'integer']),
                ),
        );
    }

    protected function tearDown(): void
    {
        if (isset($this->indices) && $this->indices->exists($this->index)) {
            $this->indices->delete($this->index);
        }

        Services::resetElasticsearch();
    }

    public function testModelInsertUpdateAndDeleteSyncDocuments(): void
    {
        $events = [];
        Events::on('elasticsearch.document.indexed', static function (DocumentIndexed $event) use (&$events): void {
            $events['indexed'][] = $event->operation->documentId;
        });
        Events::on('elasticsearch.document.updated', static function (DocumentUpdated $event) use (&$events): void {
            $events['updated'][] = $event->operation->documentId;
        });
        Events::on('elasticsearch.document.deleted', static function (DocumentDeleted $event) use (&$events): void {
            $events['deleted'][] = $event->operation->documentId;
        });
        Events::on('elasticsearch.sync.completed', static function (SyncCompleted $event) use (&$events): void {
            $events['completed'][] = $event->operation->type;
        });

        $model = new ProductModel();
        $id    = $model->insert([
            'title'  => 'Elasticsearch guide',
            'status' => 'active',
            'price'  => 12,
        ]);

        $this->assertNotFalse($id);

        $hits = $model->search('Elasticsearch');
        $this->assertCount(1, $hits);
        $this->assertSame('Elasticsearch guide', $hits[0]['title'] ?? null);

        $model->update($id, ['title' => 'Updated guide', 'status' => 'active', 'price' => 15]);
        $updated = $model->search('Updated');
        $this->assertSame('Updated guide', $updated[0]['title'] ?? null);

        $model->delete($id);
        $this->assertSame([], $model->search('Updated'));
        $this->assertSame(0, Services::elasticsearchSync()->status()['pending']);
        $this->assertSame([(string) $id], $events['indexed'] ?? []);
        $this->assertSame([(string) $id], $events['updated'] ?? []);
        $this->assertSame([(string) $id], $events['deleted'] ?? []);
        $this->assertSame(['index', 'update', 'delete'], $events['completed'] ?? []);

        Events::removeAllListeners('elasticsearch.document.indexed');
        Events::removeAllListeners('elasticsearch.document.updated');
        Events::removeAllListeners('elasticsearch.document.deleted');
        Events::removeAllListeners('elasticsearch.sync.completed');
    }

    public function testInsertBatchAndWhereDeleteSyncDocuments(): void
    {
        $model = new ProductModel();
        $model->insertBatch([
            ['title' => 'Batch keyboard', 'status' => 'active', 'price' => 11],
            ['title' => 'Batch mouse', 'status' => 'draft', 'price' => 6],
        ]);

        $this->assertCount(2, $model->search('Batch'));

        $model->where('status', 'draft')->delete();

        $this->assertSame([], $model->search('mouse'));
        $this->assertCount(1, $model->search('keyboard'));
        $this->assertSame(0, Services::elasticsearchSync()->status()['pending']);
    }
}
