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

/**
 * Turns model insert, update, and delete events into sync operations.
 */
class ModelObserver
{
    public function __construct(
        private readonly ModelSynchronizer $synchronizer,
    ) {
    }

    /**
     * @param array<string, mixed> $eventData
     *
     * @return array<string, mixed>
     */
    public function afterInsert(Model $model, array $eventData): array
    {
        if (($eventData['result'] ?? false) !== true) {
            return $eventData;
        }

        $id = $eventData['id'] ?? null;

        if ($id === null || $id === 0 || $id === '0') {
            return $eventData;
        }

        $row = $model->asArray()->find($id) ?? ($eventData['data'] ?? []);
        $this->synchronizer->index($model, $id, is_array($row) || is_object($row) ? $row : []);

        return $eventData;
    }

    /**
     * @param array<string, mixed> $eventData
     *
     * @return array<string, mixed>
     */
    public function afterUpdate(Model $model, array $eventData): array
    {
        if (($eventData['result'] ?? false) !== true) {
            return $eventData;
        }

        foreach ($this->ids($eventData['id'] ?? null) as $id) {
            $row = $model->asArray()->find($id);

            if ($row === null) {
                continue;
            }

            $this->synchronizer->update($model, $id, $row);
        }

        return $eventData;
    }

    /**
     * @param array<string, mixed> $eventData
     *
     * @return array<string, mixed>
     */
    public function afterDelete(Model $model, array $eventData): array
    {
        if (($eventData['result'] ?? false) !== true) {
            return $eventData;
        }

        foreach ($this->ids($eventData['id'] ?? null) as $id) {
            $this->synchronizer->delete($model, $id);
        }

        return $eventData;
    }

    /**
     * @return list<int|string>
     */
    private function ids(mixed $id): array
    {
        if ($id === null || $id === '') {
            return [];
        }

        if (! is_array($id)) {
            return [$id];
        }

        $ids = [];

        foreach ($id as $value) {
            if ($value !== null && $value !== '') {
                $ids[] = $value;
            }
        }

        return $ids;
    }
}
