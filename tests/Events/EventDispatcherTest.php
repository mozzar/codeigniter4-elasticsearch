<?php

declare(strict_types=1);

namespace Tests\Events;

use CodeIgniter\Events\Events;
use Mozzar\Elasticsearch\Events\DocumentIndexed;
use Mozzar\Elasticsearch\Events\EventDispatcher;
use Mozzar\Elasticsearch\Events\SyncFailed;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class EventDispatcherTest extends TestCase
{
    protected function tearDown(): void
    {
        Events::removeAllListeners('elasticsearch.document.indexed');
        Events::removeAllListeners('elasticsearch.sync.failed');
    }

    public function testDocumentIndexedEventIsDispatched(): void
    {
        $received = null;
        Events::on('elasticsearch.document.indexed', static function (DocumentIndexed $event) use (&$received): void {
            $received = $event;
        });

        $operation = new SyncOperation(SyncOperation::TYPE_INDEX, 'main', 'products', '1', ['title' => 'Guide']);
        (new EventDispatcher())->documentIndexed($operation, ['result' => 'created']);

        $this->assertInstanceOf(DocumentIndexed::class, $received);
        $this->assertSame('1', $received->operation->documentId);
        $this->assertSame('created', $received->response['result'] ?? null);
    }

    public function testSyncFailedEventIsDispatched(): void
    {
        $received = null;
        Events::on('elasticsearch.sync.failed', static function (SyncFailed $event) use (&$received): void {
            $received = $event;
        });

        $operation = new SyncOperation(SyncOperation::TYPE_DELETE, 'main', 'products', '2');
        (new EventDispatcher())->syncFailed($operation, 'timeout');

        $this->assertInstanceOf(SyncFailed::class, $received);
        $this->assertSame('timeout', $received->error);
    }
}
