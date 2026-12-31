<?php

declare(strict_types=1);

namespace Tests\Sync;

use Mozzar\Elasticsearch\Sync\InMemoryOutboxRepository;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class InMemoryOutboxRepositoryTest extends TestCase
{
    public function testPushAndStatusTransitions(): void
    {
        $outbox = new InMemoryOutboxRepository();
        $stored = $outbox->push(new SyncOperation(
            SyncOperation::TYPE_INDEX,
            'main',
            'products',
            '1',
            ['title' => 'Guide'],
        ));

        $this->assertSame(1, $outbox->countByStatus(SyncOperation::STATUS_PENDING));
        $outbox->markDone($stored);
        $this->assertSame(1, $outbox->countByStatus(SyncOperation::STATUS_DONE));
        $this->assertSame([], $outbox->pending());
    }

    public function testMarkPendingAndRequeueProcessing(): void
    {
        $outbox = new InMemoryOutboxRepository();
        $stored = $outbox->push(new SyncOperation(
            SyncOperation::TYPE_INDEX,
            'main',
            'products',
            '2',
            ['title' => 'Pending'],
        ));

        $outbox->markFailed($stored, 'timeout');
        $this->assertSame(1, $outbox->countByStatus(SyncOperation::STATUS_FAILED));

        $stored->attempts  = 0;
        $stored->lastError = null;
        $outbox->markPending($stored);
        $this->assertSame(1, $outbox->countByStatus(SyncOperation::STATUS_PENDING));

        $outbox->markProcessing($stored);
        $this->assertSame(1, $outbox->requeueProcessing());
        $this->assertSame(1, $outbox->countByStatus(SyncOperation::STATUS_PENDING));
    }
}
