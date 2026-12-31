<?php

declare(strict_types=1);

namespace Tests\Events;

use Mozzar\Elasticsearch\Events\SyncFailed;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class SyncFailedEventTest extends TestCase
{
    public function testFailedEventKeepsOperationAndError(): void
    {
        $operation = new SyncOperation(SyncOperation::TYPE_INDEX, 'main', 'products', '8');
        $event     = new SyncFailed($operation, 'timeout');

        $this->assertSame('8', $event->operation->documentId);
        $this->assertSame('timeout', $event->error);
    }
}
