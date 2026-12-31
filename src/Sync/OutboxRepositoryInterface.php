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
 * Storage contract for queued synchronization operations.
 */
interface OutboxRepositoryInterface
{
    public function ensureTable(): void;

    public function push(SyncOperation $operation): SyncOperation;

    /**
     * @return list<SyncOperation>
     */
    public function pending(int $limit = 100): array;

    /**
     * @return list<SyncOperation>
     */
    public function failed(int $limit = 100): array;

    public function markPending(SyncOperation $operation): void;

    public function markProcessing(SyncOperation $operation): void;

    public function markDone(SyncOperation $operation): void;

    public function markFailed(SyncOperation $operation, string $error): void;

    public function requeueProcessing(): int;

    public function countByStatus(string $status): int;
}
