<?php

declare(strict_types=1);

namespace Tests\Sync;

use Mozzar\Elasticsearch\Sync\InMemoryOutboxRepository;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use Mozzar\Elasticsearch\Sync\SyncQueue;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class SyncQueueTest extends TestCase
{
    public function testPushAndPendingUseOutbox(): void
    {
        $queue  = new SyncQueue(new InMemoryOutboxRepository());
        $stored = $queue->push(new SyncOperation(
            SyncOperation::TYPE_INDEX,
            'main',
            'products',
            '1',
            ['title' => 'Guide'],
        ));

        $this->assertSame(1, $stored->id);
        $this->assertCount(1, $queue->pending());
        $this->assertSame([], $queue->failed());
    }
}
