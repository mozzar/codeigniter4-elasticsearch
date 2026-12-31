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

/**
 * One index, update, or delete operation waiting to be synchronized.
 */
class SyncOperation
{
    public const TYPE_INDEX  = 'index';
    public const TYPE_UPDATE = 'update';
    public const TYPE_DELETE = 'delete';

    public const STATUS_PENDING    = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_DONE       = 'done';
    public const STATUS_FAILED     = 'failed';

    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly string $type,
        public readonly string $connection,
        public readonly string $index,
        public readonly string $documentId,
        public readonly array $payload = [],
        public readonly ?string $model = null,
        public int $attempts = 0,
        public string $status = self::STATUS_PENDING,
        public ?string $lastError = null,
        public ?int $id = null,
    ) {
        if (! in_array($this->type, [self::TYPE_INDEX, self::TYPE_UPDATE, self::TYPE_DELETE], true)) {
            throw new SynchronizationException(sprintf('Unsupported sync operation "%s".', $this->type));
        }

        if (trim($this->index) === '' || trim($this->documentId) === '') {
            throw new SynchronizationException('Sync operation requires index and document id.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'type'        => $this->type,
            'connection'  => $this->connection,
            'index'       => $this->index,
            'document_id' => $this->documentId,
            'payload'     => $this->payload,
            'model'       => $this->model,
            'attempts'    => $this->attempts,
            'status'      => $this->status,
            'last_error'  => $this->lastError,
        ];
    }
}
