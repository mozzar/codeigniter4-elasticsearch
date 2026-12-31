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

use Mozzar\Elasticsearch\Config\Elasticsearch;
use Mozzar\Elasticsearch\Events\EventDispatcher;
use Mozzar\Elasticsearch\Exceptions\SynchronizationException;
use Throwable;

/**
 * Runs or queues model synchronization according to config.
 */
class SyncManager
{
    public function __construct(
        private readonly Elasticsearch $config,
        private readonly Synchronizer $synchronizer,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly RetryHandler $retry,
        private readonly SyncQueue $queue,
        private readonly ?EventDispatcher $events = null,
    ) {
    }

    public function dispatch(SyncOperation $operation): void
    {
        if (! ($this->config->sync['enabled'] ?? true)) {
            return;
        }

        $mode = (string) ($this->config->sync['mode'] ?? 'outbox');

        if ($mode === 'outbox') {
            $stored = $this->queue->push($operation);
            $this->processOperation($stored);

            return;
        }

        try {
            $response = $this->retry->run($operation, fn (SyncOperation $current): array => $this->synchronizer->execute($current));
            $this->events?->syncCompleted($operation, is_array($response) ? $response : []);
        } catch (Throwable $exception) {
            $this->events?->syncFailed($operation, $exception->getMessage());
            $this->handleFailure($operation, $exception);
        }
    }

    public function process(int $limit = 100): int
    {
        $this->outbox->requeueProcessing();
        $processed = 0;

        foreach ($this->queue->pending($limit) as $operation) {
            $this->processOperation($operation);
            $processed++;
        }

        return $processed;
    }

    public function retryFailed(int $limit = 100): int
    {
        $retried = 0;

        foreach ($this->queue->failed($limit) as $operation) {
            $operation->status    = SyncOperation::STATUS_PENDING;
            $operation->attempts  = 0;
            $operation->lastError = null;
            $this->outbox->markPending($operation);
            $this->processOperation($operation);
            $retried++;
        }

        return $retried;
    }

    /**
     * @return array<string, int>
     */
    public function status(): array
    {
        return [
            'pending'    => $this->outbox->countByStatus(SyncOperation::STATUS_PENDING),
            'processing' => $this->outbox->countByStatus(SyncOperation::STATUS_PROCESSING),
            'failed'     => $this->outbox->countByStatus(SyncOperation::STATUS_FAILED),
            'done'       => $this->outbox->countByStatus(SyncOperation::STATUS_DONE),
        ];
    }

    private function processOperation(SyncOperation $operation): void
    {
        $this->outbox->markProcessing($operation);

        try {
            $response = $this->retry->run($operation, fn (SyncOperation $current): array => $this->synchronizer->execute($current));
            $this->outbox->markDone($operation);
            $this->events?->syncCompleted($operation, is_array($response) ? $response : []);
        } catch (Throwable $exception) {
            $this->outbox->markFailed($operation, $exception->getMessage());
            $this->events?->syncFailed($operation, $exception->getMessage());
            $this->handleFailure($operation, $exception);
        }
    }

    private function handleFailure(SyncOperation $operation, Throwable $exception): void
    {
        $policy = (string) ($this->config->sync['on_failure'] ?? 'outbox');

        if ($policy === 'outbox') {
            if ($operation->id === null) {
                $this->queue->push($operation);
            }

            return;
        }

        if ($policy === 'log') {
            log_message('error', 'Elasticsearch sync failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return;
        }

        throw new SynchronizationException($exception->getMessage(), (int) $exception->getCode(), $exception);
    }
}
