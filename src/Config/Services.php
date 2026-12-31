<?php

declare(strict_types=1);

/**
 * This file is part of the unofficial mozzar/codeigniter4-elasticsearch package.
 *
 * (c) moZZar
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Mozzar\Elasticsearch\Config;

use CodeIgniter\Config\BaseService;
use Elastic\Elasticsearch\Client;
use Mozzar\Elasticsearch\Bulk\BulkManager;
use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Client\ClientManager;
use Mozzar\Elasticsearch\Index\IndexManager;
use Mozzar\Elasticsearch\Index\IndexTemplateManager;
use Mozzar\Elasticsearch\Model\ModelObserver;
use Mozzar\Elasticsearch\Model\ModelSynchronizer;
use Mozzar\Elasticsearch\Query\QueryBuilder;
use Mozzar\Elasticsearch\Support\DocumentSerializer;
use Mozzar\Elasticsearch\Support\DocumentSerializerInterface;
use Mozzar\Elasticsearch\Support\ModelResolver;
use Mozzar\Elasticsearch\Events\EventDispatcher;
use Mozzar\Elasticsearch\Sync\OutboxRepository;
use Mozzar\Elasticsearch\Sync\OutboxRepositoryInterface;
use Mozzar\Elasticsearch\Sync\RetryHandler;
use Mozzar\Elasticsearch\Sync\SyncManager;
use Mozzar\Elasticsearch\Sync\Synchronizer;
use Mozzar\Elasticsearch\Sync\SyncQueue;

/**
 * CodeIgniter service factories for Elasticsearch.
 */
class Services extends BaseService
{
    /**
     * @var array<string, ClientManager>
     */
    private static array $managers = [];

    /**
     * @var array<string, IndexManager>
     */
    private static array $indexManagers = [];

    /**
     * @var array<string, IndexTemplateManager>
     */
    private static array $templateManagers = [];

    private static ?DocumentSerializerInterface $serializer = null;

    private static ?OutboxRepositoryInterface $outbox = null;

    private static ?SyncManager $syncManager = null;

    private static ?ModelSynchronizer $modelSynchronizer = null;

    private static ?ModelObserver $observer = null;

    private static ?EventDispatcher $events = null;

    public static function elasticsearch(?string $connection = null, bool $getShared = true): Client
    {
        $manager = static::elasticsearchManager($getShared);

        return $manager->connection($connection);
    }

    public static function elasticsearchManager(bool $getShared = true): ClientManager
    {
        if ($getShared) {
            $key = 'default';

            if (! isset(static::$managers[$key])) {
                static::$managers[$key] = static::elasticsearchManager(false);
            }

            return static::$managers[$key];
        }

        $config = static::elasticsearchConfig();

        return new ClientManager($config, new ClientFactory());
    }

    public static function elasticsearchIndices(?string $connection = null, bool $getShared = true): IndexManager
    {
        $config     = static::elasticsearchConfig();
        $connection = $connection ?? $config->default;

        if ($getShared) {
            if (! isset(static::$indexManagers[$connection])) {
                static::$indexManagers[$connection] = static::elasticsearchIndices($connection, false);
            }

            return static::$indexManagers[$connection];
        }

        return new IndexManager(
            static::elasticsearch($connection, false),
            $config->defaultIndex,
        );
    }

    public static function elasticsearchTemplates(?string $connection = null, bool $getShared = true): IndexTemplateManager
    {
        $config     = static::elasticsearchConfig();
        $connection = $connection ?? $config->default;

        if ($getShared) {
            if (! isset(static::$templateManagers[$connection])) {
                static::$templateManagers[$connection] = static::elasticsearchTemplates($connection, false);
            }

            return static::$templateManagers[$connection];
        }

        return new IndexTemplateManager(static::elasticsearch($connection, false));
    }

    public static function elasticsearchQuery(?string $connection = null, bool $getShared = true): QueryBuilder
    {
        $config     = static::elasticsearchConfig();
        $connection = $connection ?? $config->default;

        return new QueryBuilder(
            static::elasticsearch($connection, $getShared),
            $config->defaultIndex,
        );
    }

    public static function elasticsearchBulk(?string $connection = null, bool $getShared = true): BulkManager
    {
        $config     = static::elasticsearchConfig();
        $connection = $connection ?? $config->default;
        $batchSize  = (int) ($config->bulk['batch_size'] ?? 500);

        return new BulkManager(
            static::elasticsearch($connection, $getShared),
            $config->defaultIndex,
            $batchSize > 0 ? $batchSize : 500,
            (bool) ($config->bulk['enabled'] ?? true),
        );
    }

    public static function elasticsearchSerializer(bool $getShared = true): DocumentSerializerInterface
    {
        if ($getShared) {
            return static::$serializer ??= static::elasticsearchSerializer(false);
        }

        return new DocumentSerializer();
    }

    public static function elasticsearchOutbox(bool $getShared = true): OutboxRepositoryInterface
    {
        if ($getShared) {
            return static::$outbox ??= static::elasticsearchOutbox(false);
        }

        $config = static::elasticsearchConfig();
        $table  = (string) ($config->sync['outbox_table'] ?? 'elasticsearch_outbox');

        return new OutboxRepository(db_connect(), $table);
    }

    public static function elasticsearchSync(bool $getShared = true): SyncManager
    {
        if ($getShared) {
            return static::$syncManager ??= static::elasticsearchSync(false);
        }

        $config  = static::elasticsearchConfig();
        $outbox  = static::elasticsearchOutbox();
        $retry   = new RetryHandler((int) ($config->sync['max_attempts'] ?? 3));
        $manager = static::elasticsearchManager();

        return new SyncManager(
            $config,
            new Synchronizer($manager, static::elasticsearchEvents()),
            $outbox,
            $retry,
            new SyncQueue($outbox),
            static::elasticsearchEvents(),
        );
    }

    public static function elasticsearchModelSynchronizer(bool $getShared = true): ModelSynchronizer
    {
        if ($getShared) {
            return static::$modelSynchronizer ??= static::elasticsearchModelSynchronizer(false);
        }

        return new ModelSynchronizer(
            static::elasticsearchConfig(),
            static::elasticsearchSync(),
            static::elasticsearchSerializer(),
        );
    }

    public static function elasticsearchObserver(bool $getShared = true): ModelObserver
    {
        if ($getShared) {
            return static::$observer ??= static::elasticsearchObserver(false);
        }

        return new ModelObserver(static::elasticsearchModelSynchronizer());
    }

    public static function elasticsearchModels(bool $getShared = true): ModelResolver
    {
        return new ModelResolver();
    }

    public static function elasticsearchEvents(bool $getShared = true): EventDispatcher
    {
        if ($getShared) {
            return static::$events ??= static::elasticsearchEvents(false);
        }

        return new EventDispatcher();
    }

    public static function resetElasticsearch(): void
    {
        static::$managers           = [];
        static::$indexManagers      = [];
        static::$templateManagers   = [];
        static::$serializer         = null;
        static::$outbox             = null;
        static::$syncManager        = null;
        static::$modelSynchronizer  = null;
        static::$observer           = null;
        static::$events             = null;
    }

    private static function elasticsearchConfig(): Elasticsearch
    {
        $config = config('Elasticsearch');

        if (! $config instanceof Elasticsearch) {
            $config = config(Elasticsearch::class);
        }

        return $config;
    }
}
