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

namespace Mozzar\Elasticsearch\Sync;

/**
 * In-memory outbox used by tests.
 */
class InMemoryOutboxRepository implements OutboxRepositoryInterface
{
    /**
     * @var array<int, SyncOperation>
     */
    private array $operations = [];

    private int $nextId = 1;

    public function ensureTable(): void
    {
    }

    public function push(SyncOperation $operation): SyncOperation
    {
        $stored = new SyncOperation(
            $operation->type,
            $operation->connection,
            $operation->index,
            $operation->documentId,
            $operation->payload,
            $operation->model,
            $operation->attempts,
            SyncOperation::STATUS_PENDING,
            $operation->lastError,
            $this->nextId++,
        );

        $this->operations[$stored->id] = $stored;

        return $stored;
    }

    public function pending(int $limit = 100): array
    {
        return $this->byStatus(SyncOperation::STATUS_PENDING, $limit);
    }

    public function failed(int $limit = 100): array
    {
        return $this->byStatus(SyncOperation::STATUS_FAILED, $limit);
    }

    public function markPending(SyncOperation $operation): void
    {
        $this->update($operation, SyncOperation::STATUS_PENDING, $operation->attempts, $operation->lastError);
    }

    public function markProcessing(SyncOperation $operation): void
    {
        $this->update($operation, SyncOperation::STATUS_PROCESSING, $operation->attempts, $operation->lastError);
    }

    public function markDone(SyncOperation $operation): void
    {
        $this->update($operation, SyncOperation::STATUS_DONE, $operation->attempts, null);
    }

    public function markFailed(SyncOperation $operation, string $error): void
    {
        $this->update($operation, SyncOperation::STATUS_FAILED, $operation->attempts, $error);
    }

    public function requeueProcessing(): int
    {
        $count = 0;

        foreach ($this->operations as $operation) {
            if ($operation->status !== SyncOperation::STATUS_PROCESSING) {
                continue;
            }

            $operation->status = SyncOperation::STATUS_PENDING;
            $count++;
        }

        return $count;
    }

    public function countByStatus(string $status): int
    {
        $count = 0;

        foreach ($this->operations as $operation) {
            if ($operation->status === $status) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @return list<SyncOperation>
     */
    private function byStatus(string $status, int $limit): array
    {
        $result = [];

        foreach ($this->operations as $operation) {
            if ($operation->status !== $status) {
                continue;
            }

            $result[] = $operation;

            if (count($result) >= $limit) {
                break;
            }
        }

        return $result;
    }

    private function update(SyncOperation $operation, string $status, int $attempts, ?string $error): void
    {
        if ($operation->id === null || ! isset($this->operations[$operation->id])) {
            return;
        }

        $stored             = $this->operations[$operation->id];
        $stored->status     = $status;
        $stored->attempts   = $attempts;
        $stored->lastError  = $error;
        $operation->status  = $status;
        $operation->attempts = $attempts;
        $operation->lastError = $error;
    }
}
