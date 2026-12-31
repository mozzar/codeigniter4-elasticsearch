<?php

declare(strict_types=1);

namespace Tests\Package;

use Mozzar\Elasticsearch\Bulk\BulkManager;
use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Client\ClientManager;
use Mozzar\Elasticsearch\Commands\ClearIndex;
use Mozzar\Elasticsearch\Commands\CreateIndex;
use Mozzar\Elasticsearch\Commands\DeleteIndex;
use Mozzar\Elasticsearch\Commands\ElasticsearchCommand;
use Mozzar\Elasticsearch\Commands\MakeMigration;
use Mozzar\Elasticsearch\Commands\Reindex;
use Mozzar\Elasticsearch\Commands\SyncModels;
use Mozzar\Elasticsearch\Commands\SyncStatus;
use Mozzar\Elasticsearch\Config\Elasticsearch;
use Mozzar\Elasticsearch\Config\Services;
use Mozzar\Elasticsearch\Database\ElasticsearchTrait;
use Mozzar\Elasticsearch\Events\DocumentDeleted;
use Mozzar\Elasticsearch\Events\DocumentIndexed;
use Mozzar\Elasticsearch\Events\DocumentUpdated;
use Mozzar\Elasticsearch\Events\EventDispatcher;
use Mozzar\Elasticsearch\Events\SyncCompleted;
use Mozzar\Elasticsearch\Events\SyncFailed;
use Mozzar\Elasticsearch\Exceptions\ConnectionException;
use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;
use Mozzar\Elasticsearch\Exceptions\IndexNotFoundException;
use Mozzar\Elasticsearch\Exceptions\SynchronizationException;
use Mozzar\Elasticsearch\Index\IndexDefinition;
use Mozzar\Elasticsearch\Index\IndexManager;
use Mozzar\Elasticsearch\Index\IndexMapping;
use Mozzar\Elasticsearch\Index\IndexTemplateManager;
use Mozzar\Elasticsearch\Index\Migration\IndexMigration;
use Mozzar\Elasticsearch\Model\ElasticsearchModel;
use Mozzar\Elasticsearch\Model\ModelObserver;
use Mozzar\Elasticsearch\Model\ModelSynchronizer;
use Mozzar\Elasticsearch\Model\SearchableModel;
use Mozzar\Elasticsearch\Model\SearchableTrait;
use Mozzar\Elasticsearch\Publishers\ElasticsearchPublisher;
use Mozzar\Elasticsearch\Query\AggregationBuilder;
use Mozzar\Elasticsearch\Query\FilterBuilder;
use Mozzar\Elasticsearch\Query\QueryBuilder;
use Mozzar\Elasticsearch\Query\SearchQuery;
use Mozzar\Elasticsearch\Support\DocumentSerializer;
use Mozzar\Elasticsearch\Support\DocumentSerializerInterface;
use Mozzar\Elasticsearch\Support\ModelResolver;
use Mozzar\Elasticsearch\Sync\InMemoryOutboxRepository;
use Mozzar\Elasticsearch\Sync\OutboxRepository;
use Mozzar\Elasticsearch\Sync\OutboxRepositoryInterface;
use Mozzar\Elasticsearch\Sync\RetryHandler;
use Mozzar\Elasticsearch\Sync\SyncManager;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use Mozzar\Elasticsearch\Sync\SyncQueue;
use Mozzar\Elasticsearch\Sync\Synchronizer;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class PackageSurfaceTest extends TestCase
{
    public function testEveryPackageClassTraitAndInterfaceAutoloads(): void
    {
        $types = [
            BulkManager::class,
            ClientFactory::class,
            ClientManager::class,
            ClearIndex::class,
            CreateIndex::class,
            DeleteIndex::class,
            ElasticsearchCommand::class,
            MakeMigration::class,
            Reindex::class,
            SyncModels::class,
            SyncStatus::class,
            Elasticsearch::class,
            Services::class,
            DocumentDeleted::class,
            DocumentIndexed::class,
            DocumentUpdated::class,
            EventDispatcher::class,
            SyncCompleted::class,
            SyncFailed::class,
            ConnectionException::class,
            ElasticsearchException::class,
            IndexNotFoundException::class,
            SynchronizationException::class,
            IndexDefinition::class,
            IndexManager::class,
            IndexMapping::class,
            IndexTemplateManager::class,
            IndexMigration::class,
            ElasticsearchModel::class,
            ModelObserver::class,
            ModelSynchronizer::class,
            SearchableModel::class,
            ElasticsearchPublisher::class,
            AggregationBuilder::class,
            FilterBuilder::class,
            QueryBuilder::class,
            SearchQuery::class,
            DocumentSerializer::class,
            ModelResolver::class,
            InMemoryOutboxRepository::class,
            OutboxRepository::class,
            RetryHandler::class,
            SyncManager::class,
            SyncOperation::class,
            SyncQueue::class,
            Synchronizer::class,
        ];

        foreach ($types as $type) {
            $this->assertTrue(class_exists($type), $type);
        }

        $this->assertTrue(trait_exists(ElasticsearchTrait::class));
        $this->assertTrue(trait_exists(SearchableTrait::class));
        $this->assertTrue(interface_exists(DocumentSerializerInterface::class));
        $this->assertTrue(interface_exists(OutboxRepositoryInterface::class));
        $this->assertTrue(class_exists(\Config\Elasticsearch::class));
        $this->assertTrue(is_subclass_of(\Config\Elasticsearch::class, Elasticsearch::class));
    }
}
