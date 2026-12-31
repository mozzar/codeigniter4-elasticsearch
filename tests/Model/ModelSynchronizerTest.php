<?php

declare(strict_types=1);

namespace Tests\Model;

use Mozzar\Elasticsearch\Config\Elasticsearch;
use Mozzar\Elasticsearch\Model\ModelSynchronizer;
use Mozzar\Elasticsearch\Support\DocumentSerializer;
use Mozzar\Elasticsearch\Sync\InMemoryOutboxRepository;
use Mozzar\Elasticsearch\Sync\RetryHandler;
use Mozzar\Elasticsearch\Sync\SyncManager;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use Mozzar\Elasticsearch\Sync\SyncQueue;
use Mozzar\Elasticsearch\Sync\Synchronizer;
use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Client\ClientManager;
use PHPUnit\Framework\TestCase;
use Tests\Support\Models\ProductModel;

/**
 * @internal
 */
final class ModelSynchronizerTest extends TestCase
{
    public function testDisabledAutomaticSyncDoesNotQueueOperations(): void
    {
        $config = new Elasticsearch();
        $config->sync['auto_index']  = false;
        $config->sync['auto_update'] = false;
        $config->sync['auto_delete'] = false;

        $outbox = new InMemoryOutboxRepository();
        $sync   = new SyncManager(
            $config,
            new Synchronizer(new ClientManager($config, new ClientFactory())),
            $outbox,
            new RetryHandler(1),
            new SyncQueue($outbox),
        );

        $model         = new ProductModel();
        $synchronizer  = new ModelSynchronizer($config, $sync, new DocumentSerializer());

        $synchronizer->index($model, 1, ['id' => 1, 'title' => 'One']);
        $synchronizer->update($model, 1, ['id' => 1, 'title' => 'Two']);
        $synchronizer->delete($model, 1);

        $this->assertSame(0, $outbox->countByStatus(SyncOperation::STATUS_PENDING));
    }

    public function testSyncAllAcceptsAnOptionalConnection(): void
    {
        $method = new \ReflectionMethod(ModelSynchronizer::class, 'syncAll');

        $this->assertSame(3, $method->getNumberOfParameters());
        $this->assertSame('connection', $method->getParameters()[2]->getName());
        $this->assertTrue($method->getParameters()[2]->allowsNull());
    }
}
