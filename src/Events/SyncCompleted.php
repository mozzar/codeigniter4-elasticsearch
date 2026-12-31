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

use Mozzar\Elasticsearch\Sync\SyncOperation;

/**
 * Event payload fired after a synchronization operation succeeds.
 */
final class SyncCompleted
{
    /**
     * @param array<string, mixed> $response
     */
    public function __construct(
        public readonly SyncOperation $operation,
        public readonly array $response = [],
    ) {
    }
}
