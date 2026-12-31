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
 * Stores synchronization operations in the outbox.
 */
class SyncQueue
{
    public function __construct(
        private readonly OutboxRepositoryInterface $outbox,
    ) {
    }

    public function push(SyncOperation $operation): SyncOperation
    {
        return $this->outbox->push($operation);
    }

    /**
     * @return list<SyncOperation>
     */
    public function pending(int $limit = 100): array
    {
        return $this->outbox->pending($limit);
    }

    /**
     * @return list<SyncOperation>
     */
    public function failed(int $limit = 100): array
    {
        return $this->outbox->failed($limit);
    }
}
