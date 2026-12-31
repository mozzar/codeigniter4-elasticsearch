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

use Mozzar\Elasticsearch\Exceptions\SynchronizationException;
use Throwable;

/**
 * Retries a synchronization operation up to the configured limit.
 */
class RetryHandler
{
    public function __construct(
        private readonly int $maxAttempts = 3,
    ) {
        if ($this->maxAttempts < 1) {
            throw new SynchronizationException('Retry max attempts must be at least 1.');
        }
    }

    public function maxAttempts(): int
    {
        return $this->maxAttempts;
    }

    public function canRetry(SyncOperation $operation): bool
    {
        return $operation->attempts < $this->maxAttempts;
    }

    /**
     * @param callable(SyncOperation): mixed $handler
     */
    public function run(SyncOperation $operation, callable $handler): mixed
    {
        $last = null;

        while ($this->canRetry($operation)) {
            $operation->attempts++;

            try {
                return $handler($operation);
            } catch (Throwable $exception) {
                $last = $exception;
                $operation->lastError = $exception->getMessage();
            }
        }

        throw new SynchronizationException(
            $last?->getMessage() ?? 'Synchronization failed.',
            (int) ($last?->getCode() ?? 0),
            $last,
        );
    }
}
