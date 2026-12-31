<?php

declare(strict_types=1);

namespace Tests\Events;

use Mozzar\Elasticsearch\Events\DocumentDeleted;
use Mozzar\Elasticsearch\Events\DocumentUpdated;
use Mozzar\Elasticsearch\Events\SyncCompleted;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class EventObjectsTest extends TestCase
{
    public function testEventObjectsExposeOperationAndResponse(): void
    {
        $operation = new SyncOperation(SyncOperation::TYPE_UPDATE, 'main', 'products', '4', ['title' => 'Updated']);

        $updated = new DocumentUpdated($operation, ['result' => 'updated']);
        $deleted = new DocumentDeleted($operation, ['result' => 'deleted']);
        $completed = new SyncCompleted($operation, ['result' => 'updated']);

        $this->assertSame('4', $updated->operation->documentId);
        $this->assertSame('updated', $updated->response['result']);
        $this->assertSame('deleted', $deleted->response['result']);
        $this->assertSame(SyncOperation::TYPE_UPDATE, $completed->operation->type);
    }
}
