<?php

declare(strict_types=1);

namespace Tests\Sync;

use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Client\ClientManager;
use Mozzar\Elasticsearch\Config\Elasticsearch;
use Mozzar\Elasticsearch\Sync\InMemoryOutboxRepository;
use Mozzar\Elasticsearch\Sync\RetryHandler;
use Mozzar\Elasticsearch\Sync\SyncManager;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use Mozzar\Elasticsearch\Sync\SyncQueue;
use Mozzar\Elasticsearch\Sync\Synchronizer;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class SyncManagerTest extends TestCase
{
    public function testDisabledSyncDoesNotQueueOperations(): void
    {
        $outbox = new InMemoryOutboxRepository();
        $manager = $this->manager($outbox, false);

        $manager->dispatch(new SyncOperation(
            SyncOperation::TYPE_INDEX,
            'main',
            'products',
            '1',
            ['title' => 'Guide'],
        ));

        $this->assertSame(0, $outbox->countByStatus(SyncOperation::STATUS_PENDING));
        $this->assertSame([
            'pending'    => 0,
            'processing' => 0,
            'failed'     => 0,
            'done'       => 0,
        ], $manager->status());
    }

    public function testStatusCountsQueuedOperations(): void
    {
        $outbox = new InMemoryOutboxRepository();
        $outbox->push(new SyncOperation(SyncOperation::TYPE_DELETE, 'main', 'products', '2'));
        $manager = $this->manager($outbox, true);

        $this->assertSame(1, $manager->status()['pending']);
    }

    public function testOutboxFailurePolicyDoesNotThrow(): void
    {
        $outbox  = new InMemoryOutboxRepository();
        $manager = $this->failingManager($outbox, 'outbox');

        $manager->dispatch(new SyncOperation(
            SyncOperation::TYPE_INDEX,
            'main',
            'products',
            '1',
            ['title' => 'Guide'],
        ));

        $this->assertSame(1, $outbox->countByStatus(SyncOperation::STATUS_FAILED));
    }

    public function testThrowFailurePolicyRaisesSynchronizationException(): void
    {
        $this->expectException(\Mozzar\Elasticsearch\Exceptions\SynchronizationException::class);

        $this->failingManager(new InMemoryOutboxRepository(), 'throw')->dispatch(new SyncOperation(
            SyncOperation::TYPE_INDEX,
            'main',
            'products',
            '1',
            ['title' => 'Guide'],
        ));
    }

    public function testProcessRequeuesInterruptedOperations(): void
    {
        $outbox  = new InMemoryOutboxRepository();
        $stored  = $outbox->push(new SyncOperation(SyncOperation::TYPE_DELETE, 'main', 'products', '3'));
        $outbox->markProcessing($stored);
        $manager = $this->failingManager($outbox, 'outbox');

        $this->assertSame(1, $manager->process());
        $this->assertSame(1, $outbox->countByStatus(SyncOperation::STATUS_FAILED));
        $this->assertSame(0, $outbox->countByStatus(SyncOperation::STATUS_PROCESSING));
    }

    public function testRetryFailedResetsAttemptsAndRetries(): void
    {
        $outbox    = new InMemoryOutboxRepository();
        $operation = $outbox->push(new SyncOperation(
            SyncOperation::TYPE_INDEX,
            'main',
            'products',
            '4',
            ['title' => 'Retry'],
            null,
            3,
            SyncOperation::STATUS_FAILED,
            'timeout',
        ));
        $outbox->markFailed($operation, 'timeout');
        $manager = $this->failingManager($outbox, 'outbox');

        $this->assertSame(1, $manager->retryFailed());
        $failed = $outbox->failed();
        $this->assertCount(1, $failed);
        $this->assertSame(1, $failed[0]->attempts);
    }

    private function manager(InMemoryOutboxRepository $outbox, bool $enabled): SyncManager
    {
        $config = new Elasticsearch();
        $config->sync['enabled'] = $enabled;
        $clients = new ClientManager($config, new ClientFactory());

        return new SyncManager(
            $config,
            new Synchronizer($clients),
            $outbox,
            new RetryHandler(3),
            new SyncQueue($outbox),
        );
    }

    private function failingManager(InMemoryOutboxRepository $outbox, string $onFailure): SyncManager
    {
        $config = new Elasticsearch();
        $config->connections['main']['hosts']   = ['http://127.0.0.1:1'];
        $config->connections['main']['timeout'] = 1;
        $config->connections['main']['retries'] = 0;
        $config->sync['on_failure']             = $onFailure;
        $clients = new ClientManager($config, new ClientFactory());

        return new SyncManager(
            $config,
            new Synchronizer($clients),
            $outbox,
            new RetryHandler(1),
            new SyncQueue($outbox),
        );
    }
}
