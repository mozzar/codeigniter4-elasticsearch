<?php

declare(strict_types=1);

namespace Tests\Sync;

use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Client\ClientManager;
use Mozzar\Elasticsearch\Config\Elasticsearch;
use Mozzar\Elasticsearch\Index\IndexManager;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use Mozzar\Elasticsearch\Sync\Synchronizer;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
final class SynchronizerIntegrationTest extends TestCase
{
    private IndexManager $indices;

    private string $index;

    protected function setUp(): void
    {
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

        $this->index   = 'ci4_es_sync_' . bin2hex(random_bytes(4));
        $this->indices = new IndexManager($client);
        $this->indices->create($this->index);
    }

    protected function tearDown(): void
    {
        if (isset($this->indices) && $this->indices->exists($this->index)) {
            $this->indices->delete($this->index);
        }
    }

    public function testIndexUpdateAndDeleteReachElasticsearch(): void
    {
        $config = new Elasticsearch();
        $config->connections['main']['hosts'] = ['http://127.0.0.1:9200'];
        $synchronizer = new Synchronizer(new ClientManager($config, new ClientFactory()));

        $indexed = $synchronizer->execute(new SyncOperation(
            SyncOperation::TYPE_INDEX,
            'main',
            $this->index,
            '1',
            ['title' => 'Indexed'],
        ));
        $this->assertContains($indexed['result'] ?? '', ['created', 'updated']);

        $updated = $synchronizer->execute(new SyncOperation(
            SyncOperation::TYPE_UPDATE,
            'main',
            $this->index,
            '1',
            ['title' => 'Updated'],
        ));
        $this->assertSame('updated', $updated['result'] ?? null);

        $deleted = $synchronizer->execute(new SyncOperation(
            SyncOperation::TYPE_DELETE,
            'main',
            $this->index,
            '1',
        ));
        $this->assertContains($deleted['result'] ?? '', ['deleted', 'not_found']);
    }
}
