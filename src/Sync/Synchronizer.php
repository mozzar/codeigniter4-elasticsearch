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

use Elastic\Elasticsearch\Exception\ClientResponseException;
use Mozzar\Elasticsearch\Client\ClientManager;
use Mozzar\Elasticsearch\Events\EventDispatcher;
use Mozzar\Elasticsearch\Exceptions\SynchronizationException;
use Throwable;

/**
 * Sends a synchronization operation to Elasticsearch.
 */
class Synchronizer
{
    public function __construct(
        private readonly ClientManager $clients,
        private readonly ?EventDispatcher $events = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(SyncOperation $operation): array
    {
        $client = $this->clients->connection($operation->connection);

        try {
            $response = match ($operation->type) {
                SyncOperation::TYPE_INDEX, SyncOperation::TYPE_UPDATE => $client->index([
                    'index'   => $operation->index,
                    'id'      => $operation->documentId,
                    'refresh' => true,
                    'body'    => $operation->payload,
                ])->asArray(),
                SyncOperation::TYPE_DELETE => $this->delete($operation),
                default => throw new SynchronizationException(sprintf('Unsupported sync operation "%s".', $operation->type)),
            };

            $this->dispatchDocumentEvent($operation, $response);

            return $response;
        } catch (SynchronizationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new SynchronizationException($exception->getMessage(), (int) $exception->getCode(), $exception);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function delete(SyncOperation $operation): array
    {
        $client = $this->clients->connection($operation->connection);

        try {
            return $client->delete([
                'index'   => $operation->index,
                'id'      => $operation->documentId,
                'refresh' => true,
            ])->asArray();
        } catch (ClientResponseException $exception) {
            if ($exception->getCode() === 404) {
                return [
                    'result' => 'not_found',
                    '_id'    => $operation->documentId,
                ];
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $response
     */
    private function dispatchDocumentEvent(SyncOperation $operation, array $response): void
    {
        if ($this->events === null) {
            return;
        }

        match ($operation->type) {
            SyncOperation::TYPE_INDEX  => $this->events->documentIndexed($operation, $response),
            SyncOperation::TYPE_UPDATE => $this->events->documentUpdated($operation, $response),
            SyncOperation::TYPE_DELETE => $this->events->documentDeleted($operation, $response),
            default                    => null,
        };
    }
}
