<?php

declare(strict_types=1);

namespace Tests\Sync;

use Mozzar\Elasticsearch\Exceptions\SynchronizationException;
use Mozzar\Elasticsearch\Sync\RetryHandler;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @internal
 */
final class RetryHandlerTest extends TestCase
{
    public function testRetriesUntilSuccess(): void
    {
        $handler   = new RetryHandler(3);
        $operation = new SyncOperation(SyncOperation::TYPE_INDEX, 'main', 'products', '1');
        $calls     = 0;

        $result = $handler->run($operation, static function () use (&$calls): string {
            $calls++;

            if ($calls < 2) {
                throw new RuntimeException('temporary');
            }

            return 'ok';
        });

        $this->assertSame('ok', $result);
        $this->assertSame(2, $operation->attempts);
    }

    public function testThrowsAfterMaxAttempts(): void
    {
        $handler   = new RetryHandler(2);
        $operation = new SyncOperation(SyncOperation::TYPE_DELETE, 'main', 'products', '1');

        $this->expectException(SynchronizationException::class);

        $handler->run($operation, static function (): void {
            throw new RuntimeException('down');
        });
    }
}
