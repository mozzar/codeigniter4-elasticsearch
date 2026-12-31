<?php

declare(strict_types=1);

namespace Tests\Sync;

use Config\Database;
use Mozzar\Elasticsearch\Sync\OutboxRepository;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class OutboxRepositoryTest extends TestCase
{
    protected function tearDown(): void
    {
        $db = Database::connect('tests');

        if ($db->tableExists('elasticsearch_outbox')) {
            $db->table('elasticsearch_outbox')->truncate();
        }
    }

    public function testDatabaseOutboxPersistsPendingOperations(): void
    {
        $db     = Database::connect('tests');
        $outbox = new OutboxRepository($db, 'elasticsearch_outbox');
        $outbox->ensureTable();
        $db->table('elasticsearch_outbox')->truncate();

        $stored = $outbox->push(new SyncOperation(
            SyncOperation::TYPE_UPDATE,
            'main',
            'products',
            '9',
            ['title' => 'Updated'],
            'Tests\\Support\\Models\\ProductModel',
        ));

        $this->assertNotNull($stored->id);
        $pending = $outbox->pending();
        $this->assertCount(1, $pending);
        $this->assertSame('9', $pending[0]->documentId);
        $this->assertSame(['title' => 'Updated'], $pending[0]->payload);

        $outbox->markFailed($pending[0], 'timeout');
        $this->assertSame(1, $outbox->countByStatus(SyncOperation::STATUS_FAILED));

        $pending[0]->attempts  = 0;
        $pending[0]->lastError = null;
        $outbox->markPending($pending[0]);
        $this->assertSame(1, $outbox->countByStatus(SyncOperation::STATUS_PENDING));

        $outbox->markProcessing($pending[0]);
        $this->assertSame(1, $outbox->requeueProcessing());
        $this->assertSame(1, $outbox->countByStatus(SyncOperation::STATUS_PENDING));
    }
}
