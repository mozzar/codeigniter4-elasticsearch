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

namespace Mozzar\Elasticsearch\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Mozzar\Elasticsearch\Config\Services;
use Mozzar\Elasticsearch\Index\IndexManager;
use Mozzar\Elasticsearch\Model\ModelSynchronizer;
use Mozzar\Elasticsearch\Support\ModelResolver;
use Mozzar\Elasticsearch\Sync\SyncManager;

/**
 * Shared helpers for Elasticsearch Spark commands.
 */
abstract class ElasticsearchCommand extends BaseCommand
{
    protected $group = 'Elasticsearch';

    protected function indices(?string $connection = null): IndexManager
    {
        $service = function_exists('service') ? service('elasticsearchIndices', $connection) : null;

        return $service instanceof IndexManager
            ? $service
            : Services::elasticsearchIndices($connection);
    }

    protected function sync(): SyncManager
    {
        $service = function_exists('service') ? service('elasticsearchSync') : null;

        return $service instanceof SyncManager
            ? $service
            : Services::elasticsearchSync();
    }

    protected function models(): ModelResolver
    {
        $service = function_exists('service') ? service('elasticsearchModels') : null;

        return $service instanceof ModelResolver
            ? $service
            : Services::elasticsearchModels();
    }

    protected function modelSynchronizer(): ModelSynchronizer
    {
        $service = function_exists('service') ? service('elasticsearchModelSynchronizer') : null;

        return $service instanceof ModelSynchronizer
            ? $service
            : Services::elasticsearchModelSynchronizer();
    }

    /**
     * @param array<array-key, string|null> $params
     */
    protected function argument(array $params, int $index, string $name): string
    {
        $value = $params[$index] ?? CLI::getOption($name);

        return is_string($value) ? trim($value) : '';
    }

    protected function connectionOption(): ?string
    {
        $connection = CLI::getOption('connection');

        return is_string($connection) && $connection !== '' ? $connection : null;
    }
}
