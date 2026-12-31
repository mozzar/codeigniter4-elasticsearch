<?php

declare(strict_types=1);

namespace Tests\Sync;

use Mozzar\Elasticsearch\Exceptions\SynchronizationException;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class SyncOperationTest extends TestCase
{
    public function testRejectsUnknownType(): void
    {
        $this->expectException(SynchronizationException::class);

        new SyncOperation('upsert', 'main', 'products', '1');
    }
}
