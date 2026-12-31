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

/**
 * Adds Elasticsearch index metadata, search, and model callbacks.
 */
trait SearchableTrait
{
    public string $elasticsearchIndex = '';

    public string $elasticsearchConnection = '';

    /**
     * @var list<string>
     */
    public array $elasticsearchFields = [];

    /**
     * @var list<int|string>
     */
    private array $elasticsearchDeleteIds = [];

    protected function initializeSearchable(): void
    {
        $this->afterInsert[]      = 'syncElasticsearchAfterInsert';
        $this->afterUpdate[]      = 'syncElasticsearchAfterUpdate';
        $this->beforeDelete[]     = 'syncElasticsearchBeforeDelete';
        $this->afterDelete[]      = 'syncElasticsearchAfterDelete';
        $this->afterInsertBatch[] = 'syncElasticsearchAfterInsertBatch';
        $this->afterUpdateBatch[] = 'syncElasticsearchAfterUpdateBatch';
    }

    /**
     * @param array<string, mixed> $eventData
     *
     * @return array<string, mixed>
     */
    protected function syncElasticsearchAfterInsert(array $eventData): array
    {
        return $this->elasticsearchObserver()->afterInsert($this, $eventData);
    }

    /**
     * @param array<string, mixed> $eventData
     *
     * @return array<string, mixed>
     */
    protected function syncElasticsearchAfterUpdate(array $eventData): array
    {
        return $this->elasticsearchObserver()->afterUpdate($this, $eventData);
    }

    /**
     * @param array<string, mixed> $eventData
     *
     * @return array<string, mixed>
     */
    protected function syncElasticsearchBeforeDelete(array $eventData): array
    {
        $this->elasticsearchDeleteIds = $this->resolveDeletedIds($eventData['id'] ?? null);

        return $eventData;
    }

    /**
     * @param array<string, mixed> $eventData
     *
     * @return array<string, mixed>
     */
    protected function syncElasticsearchAfterDelete(array $eventData): array
    {
        if (($eventData['id'] ?? null) === null && $this->elasticsearchDeleteIds !== []) {
            $eventData['id'] = $this->elasticsearchDeleteIds;
        }

        $this->elasticsearchDeleteIds = [];

        return $this->elasticsearchObserver()->afterDelete($this, $eventData);
    }

    /**
     * @param array<string, mixed> $eventData
     *
     * @return array<string, mixed>
     */
    protected function syncElasticsearchAfterInsertBatch(array $eventData): array
    {
        if (($eventData['result'] ?? false) === false) {
            return $eventData;
        }

        foreach ($this->resolveInsertedRows($eventData['data'] ?? []) as $row) {
            $this->elasticsearchObserver()->afterInsert($this, [
                'id'     => $row[$this->primaryKey],
                'data'   => $row,
                'result' => true,
            ]);
        }

        return $eventData;
    }

    /**
     * @param array<string, mixed> $eventData
     *
     * @return array<string, mixed>
     */
    protected function syncElasticsearchAfterUpdateBatch(array $eventData): array
    {
        if (($eventData['result'] ?? false) === false) {
            return $eventData;
        }

        foreach ($eventData['data'] ?? [] as $row) {
            if (! is_array($row) || ! isset($row[$this->primaryKey])) {
                continue;
            }

            $this->elasticsearchObserver()->afterUpdate($this, [
                'id'     => $row[$this->primaryKey],
                'data'   => $row,
                'result' => true,
            ]);
        }

        return $eventData;
    }

    public function searchIndex(): string
    {
        return $this->elasticsearchIndex !== '' ? $this->elasticsearchIndex : (string) $this->table;
    }

    public function searchConnection(): string
    {
        return $this->elasticsearchConnection;
    }

    public function searchPrimaryKey(): string
    {
        return (string) $this->primaryKey;
    }

    /**
     * @return list<string>
     */
    public function searchFields(): array
    {
        return $this->elasticsearchFields;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function search(string $term, ?string $field = null): array
    {
        $connection = $this->searchConnection() !== '' ? $this->searchConnection() : null;
        $query      = function_exists('service') ? service('elasticsearchQuery', $connection) : null;

        if (! $query instanceof \Mozzar\Elasticsearch\Query\QueryBuilder) {
            $query = \Mozzar\Elasticsearch\Config\Services::elasticsearchQuery($connection);
        }

        $query = $query->index($this->searchIndex());

        if (is_string($field) && $field !== '') {
            return $query->match($field, $term)->hits();
        }

        if ($this->elasticsearchFields !== []) {
            return $query->multiMatch($term, $this->elasticsearchFields)->hits();
        }

        return $query->match('title', $term)->hits();
    }

    public function syncToElasticsearch(): int
    {
        $synchronizer = function_exists('service') ? service('elasticsearchModelSynchronizer') : null;

        if (! $synchronizer instanceof ModelSynchronizer) {
            $synchronizer = \Mozzar\Elasticsearch\Config\Services::elasticsearchModelSynchronizer();
        }

        $connection = $this->searchConnection() !== '' ? $this->searchConnection() : null;

        return $synchronizer->syncAll($this, 500, $connection);
    }

    private function elasticsearchObserver(): ModelObserver
    {
        if (function_exists('service')) {
            $observer = service('elasticsearchObserver');

            if ($observer instanceof ModelObserver) {
                return $observer;
            }
        }

        return \Mozzar\Elasticsearch\Config\Services::elasticsearchObserver();
    }

    /**
     * @param list<mixed>|mixed $rows
     *
     * @return list<array<string, mixed>>
     */
    private function resolveInsertedRows(mixed $rows): array
    {
        if (! is_array($rows) || $rows === []) {
            return [];
        }

        $resolved = [];
        $missing  = false;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            if (! isset($row[$this->primaryKey]) || $row[$this->primaryKey] === '' || $row[$this->primaryKey] === null) {
                $missing = true;
                break;
            }

            $resolved[] = $row;
        }

        if (! $missing) {
            return $resolved;
        }

        $found = $this->asArray()->orderBy($this->primaryKey, 'DESC')->findAll(count($rows));

        return array_reverse(is_array($found) ? $found : []);
    }

    /**
     * @return list<int|string>
     */
    private function resolveDeletedIds(mixed $id): array
    {
        if ($id !== null && $id !== '') {
            $ids = is_array($id) ? $id : [$id];
            $resolved = [];

            foreach ($ids as $value) {
                if ($value !== null && $value !== '') {
                    $resolved[] = $value;
                }
            }

            return $resolved;
        }

        $sql  = $this->builder()->getCompiledSelect(false);
        $rows = $this->db->query($sql)->getResultArray();
        $resolved = [];

        foreach ($rows as $row) {
            if (isset($row[$this->primaryKey]) && $row[$this->primaryKey] !== '') {
                $resolved[] = $row[$this->primaryKey];
            }
        }

        return $resolved;
    }
}
