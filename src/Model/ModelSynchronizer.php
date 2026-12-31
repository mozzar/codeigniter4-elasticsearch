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

namespace Mozzar\Elasticsearch\Model;

use CodeIgniter\Model;
use Mozzar\Elasticsearch\Config\Elasticsearch;
use Mozzar\Elasticsearch\Support\DocumentSerializerInterface;
use Mozzar\Elasticsearch\Sync\SyncManager;
use Mozzar\Elasticsearch\Sync\SyncOperation;

/**
 * Builds sync operations from model rows and sends them to SyncManager.
 */
class ModelSynchronizer
{
    public function __construct(
        private readonly Elasticsearch $config,
        private readonly SyncManager $sync,
        private readonly DocumentSerializerInterface $serializer,
    ) {
    }

    /**
     * @param array<string, mixed>|object $row
     */
    public function index(Model $model, mixed $id, array|object $row): void
    {
        if (! $this->enabled('auto_index')) {
            return;
        }

        $this->sync->dispatch($this->operation($model, SyncOperation::TYPE_INDEX, $id, $row));
    }

    /**
     * @param array<string, mixed>|object $row
     */
    public function update(Model $model, mixed $id, array|object $row): void
    {
        if (! $this->enabled('auto_update')) {
            return;
        }

        $this->sync->dispatch($this->operation($model, SyncOperation::TYPE_UPDATE, $id, $row));
    }

    public function delete(Model $model, mixed $id): void
    {
        if (! $this->enabled('auto_delete')) {
            return;
        }

        $this->sync->dispatch($this->operation($model, SyncOperation::TYPE_DELETE, $id, []));
    }

    public function syncAll(Model $model, int $batchSize = 500, ?string $connection = null): int
    {
        $synced = 0;
        $offset = 0;

        do {
            $rows = $model->asArray()->findAll($batchSize, $offset);

            foreach ($rows as $row) {
                $id = $this->serializer->id($row, $this->primaryKey($model));
                $this->sync->dispatch($this->operation($model, SyncOperation::TYPE_INDEX, $id, $row, $connection));
                $synced++;
            }

            $offset += $batchSize;
        } while (count($rows) === $batchSize);

        return $synced;
    }

    /**
     * @param array<string, mixed>|object $row
     */
    private function operation(Model $model, string $type, mixed $id, array|object $row, ?string $connection = null): SyncOperation
    {
        $payload = $type === SyncOperation::TYPE_DELETE
            ? []
            : $this->serializer->serialize($row, $this->fields($model));

        return new SyncOperation(
            $type,
            $connection !== null && $connection !== '' ? $connection : $this->connection($model),
            $this->resolveIndex($model),
            (string) $id,
            $payload,
            $model::class,
        );
    }

    private function enabled(string $flag): bool
    {
        return (bool) ($this->config->sync['enabled'] ?? true)
            && (bool) ($this->config->sync[$flag] ?? true);
    }

    private function resolveIndex(Model $model): string
    {
        if (method_exists($model, 'searchIndex')) {
            $index = $model->searchIndex();

            if (is_string($index) && $index !== '') {
                return $index;
            }
        }

        return $this->config->defaultIndex;
    }

    private function connection(Model $model): string
    {
        if (method_exists($model, 'searchConnection')) {
            $connection = $model->searchConnection();

            if (is_string($connection) && $connection !== '') {
                return $connection;
            }
        }

        return $this->config->default;
    }

    /**
     * @return list<string>
     */
    private function fields(Model $model): array
    {
        if (method_exists($model, 'searchFields')) {
            $fields = $model->searchFields();

            return is_array($fields) ? array_values($fields) : [];
        }

        return [];
    }

    private function primaryKey(Model $model): string
    {
        if (method_exists($model, 'searchPrimaryKey')) {
            return (string) $model->searchPrimaryKey();
        }

        return 'id';
    }
}
