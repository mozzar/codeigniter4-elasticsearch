<?php

declare(strict_types=1);

namespace Tests\Config;

use Mozzar\Elasticsearch\Bulk\BulkManager;
use Mozzar\Elasticsearch\Config\Services;
use Mozzar\Elasticsearch\Index\IndexManager;
use Mozzar\Elasticsearch\Index\IndexTemplateManager;
use Mozzar\Elasticsearch\Events\EventDispatcher;
use Mozzar\Elasticsearch\Query\QueryBuilder;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ServicesTest extends TestCase
{
    protected function setUp(): void
    {
        Services::resetElasticsearch();
    }

    protected function tearDown(): void
    {
        Services::resetElasticsearch();
    }

    public function testIndicesAndTemplatesAreSharedPerConnection(): void
    {
        $indices   = Services::elasticsearchIndices(null, true);
        $templates = Services::elasticsearchTemplates(null, true);

        $this->assertInstanceOf(IndexManager::class, $indices);
        $this->assertInstanceOf(IndexTemplateManager::class, $templates);
        $this->assertSame($indices, Services::elasticsearchIndices(null, true));
        $this->assertSame($templates, Services::elasticsearchTemplates(null, true));
        $this->assertNotSame($indices, Services::elasticsearchIndices(null, false));
    }

    public function testQueryAndBulkServicesReturnFreshBuilders(): void
    {
        $this->assertInstanceOf(QueryBuilder::class, Services::elasticsearchQuery());
        $this->assertInstanceOf(BulkManager::class, Services::elasticsearchBulk());
        $this->assertNotSame(Services::elasticsearchQuery(), Services::elasticsearchQuery());
        $this->assertNotSame(Services::elasticsearchBulk(), Services::elasticsearchBulk());
    }

    public function testSyncServicesAreShared(): void
    {
        $this->assertSame(Services::elasticsearchSerializer(), Services::elasticsearchSerializer());
        $this->assertSame(Services::elasticsearchSync(), Services::elasticsearchSync());
        $this->assertSame(Services::elasticsearchObserver(), Services::elasticsearchObserver());
        $this->assertInstanceOf(EventDispatcher::class, Services::elasticsearchEvents());
        $this->assertSame(Services::elasticsearchEvents(), Services::elasticsearchEvents());
    }
}
