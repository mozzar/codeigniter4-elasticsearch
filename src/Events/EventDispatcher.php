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

namespace Mozzar\Elasticsearch\Events;

use CodeIgniter\Events\Events;
use Mozzar\Elasticsearch\Sync\SyncOperation;
use Throwable;

/**
 * Dispatches document and synchronization events through CodeIgniter Events.
 */
class EventDispatcher
{
    /**
     * @param array<string, mixed> $response
     */
    public function documentIndexed(SyncOperation $operation, array $response = []): void
    {
        $this->trigger('elasticsearch.document.indexed', new DocumentIndexed($operation, $response));
    }

    /**
     * @param array<string, mixed> $response
     */
    public function documentUpdated(SyncOperation $operation, array $response = []): void
    {
        $this->trigger('elasticsearch.document.updated', new DocumentUpdated($operation, $response));
    }

    /**
     * @param array<string, mixed> $response
     */
    public function documentDeleted(SyncOperation $operation, array $response = []): void
    {
        $this->trigger('elasticsearch.document.deleted', new DocumentDeleted($operation, $response));
    }

    /**
     * @param array<string, mixed> $response
     */
    public function syncCompleted(SyncOperation $operation, array $response = []): void
    {
        $this->trigger('elasticsearch.sync.completed', new SyncCompleted($operation, $response));
    }

    public function syncFailed(SyncOperation $operation, string $error): void
    {
        $this->trigger('elasticsearch.sync.failed', new SyncFailed($operation, $error));
    }

    private function trigger(string $name, object $event): void
    {
        if (! class_exists(Events::class)) {
            return;
        }

        try {
            Events::trigger($name, $event);
        } catch (Throwable) {
            // Event listeners must not break indexing or synchronization.
        }
    }
}
