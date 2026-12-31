<?php

declare(strict_types=1);

namespace Tests\Bulk;

use Mozzar\Elasticsearch\Bulk\BulkManager;
use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class BulkManagerTest extends TestCase
{
    public function testPendingOperationsAreCounted(): void
    {
        $bulk = new BulkManager(
            (new ClientFactory())->create(['hosts' => ['http://127.0.0.1:9200']]),
            'products',
            500,
        );

        $bulk->index(['title' => 'One'], '1')
            ->create(['title' => 'Two'], '2')
            ->update('1', ['title' => 'Updated'])
            ->delete('2');

        $this->assertSame(4, $bulk->pending());
    }

    public function testInvalidBatchSizeIsRejected(): void
    {
        $this->expectException(ElasticsearchException::class);
        $this->expectExceptionMessage('batch size');

        new BulkManager(
            (new ClientFactory())->create(['hosts' => ['http://127.0.0.1:9200']]),
            'products',
            0,
        );
    }

    public function testDisabledBulkAcceptsTheEnabledFlag(): void
    {
        $bulk = new BulkManager(
            (new ClientFactory())->create(['hosts' => ['http://127.0.0.1:9200']]),
            'products',
            500,
            false,
        );

        $this->assertSame(0, $bulk->pending());
        $this->assertSame(['errors' => false, 'items' => []], $bulk->flush());
    }
}
