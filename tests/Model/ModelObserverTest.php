<?php

declare(strict_types=1);

namespace Tests\Model;

use Config\Database;
use Mozzar\Elasticsearch\Config\Services;
use Mozzar\Elasticsearch\Model\ModelObserver;
use PHPUnit\Framework\TestCase;
use Tests\Support\Models\ProductModel;

/**
 * @internal
 */
final class ModelObserverTest extends TestCase
{
    protected function setUp(): void
    {
        Services::resetElasticsearch();

        $db = Database::connect('tests');

        if ($db->tableExists('elasticsearch_outbox')) {
            $db->table('elasticsearch_outbox')->truncate();
        }
    }

    public function testFailedInsertDoesNotQueueSynchronization(): void
    {
        $eventData = ['id' => 1, 'data' => ['title' => 'Guide'], 'result' => false];
        $result    = (new ModelObserver(Services::elasticsearchModelSynchronizer()))
            ->afterInsert(new ProductModel(), $eventData);

        $this->assertSame($eventData, $result);
        $this->assertSame(0, Services::elasticsearchSync()->status()['pending']);
    }
}
