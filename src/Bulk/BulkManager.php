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

namespace Mozzar\Elasticsearch\Bulk;

use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;
use Mozzar\Elasticsearch\Exceptions\IndexNotFoundException;
use Throwable;

/**
 * Bulk API helper.
 *
 * Queues index, create, update, and delete operations and flushes them
 * in batches through the official Elasticsearch client.
 */
class BulkManager
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $body = [];

    private int $operations = 0;

    private bool $refresh = false;

    public function __construct(
        private readonly Client $client,
        private readonly string $defaultIndex = '',
        private readonly int $batchSize = 500,
        private readonly bool $enabled = true,
    ) {
        if ($this->batchSize < 1) {
            throw new ElasticsearchException('Bulk batch size must be at least 1.');
        }
    }

    /**
     * @param array<string, mixed> $document
     */
    public function index(array $document, ?string $id = null, ?string $index = null): self
    {
        return $this->queueDocument('index', $document, $id, $index);
    }

    /**
     * @param array<string, mixed> $document
     */
    public function create(array $document, ?string $id = null, ?string $index = null): self
    {
        return $this->queueDocument('create', $document, $id, $index);
    }

    /**
     * @param array<string, mixed> $document
     */
    public function update(string $id, array $document, ?string $index = null): self
    {
        $meta = ['_index' => $this->resolveIndex($index), '_id' => $id];
        $this->body[] = ['update' => $meta];
        $this->body[] = ['doc' => $document];
        $this->operations++;
        $this->flushIfNeeded();

        return $this;
    }

    public function delete(string $id, ?string $index = null): self
    {
        $this->body[] = [
            'delete' => [
                '_index' => $this->resolveIndex($index),
                '_id'    => $id,
            ],
        ];
        $this->operations++;
        $this->flushIfNeeded();

        return $this;
    }

    public function refresh(bool $refresh = true): self
    {
        $this->refresh = $refresh;

        return $this;
    }

    public function pending(): int
    {
        return $this->operations;
    }

    /**
     * @return array<string, mixed>
     */
    public function flush(): array
    {
        if ($this->body === []) {
            return [
                'errors' => false,
                'items'  => [],
            ];
        }

        $params = ['body' => $this->body];

        if ($this->refresh) {
            $params['refresh'] = true;
        }

        $index = $this->indexFromBody();

        try {
            $response = $this->client->bulk($params)->asArray();
        } catch (ClientResponseException $exception) {
            if ($exception->getCode() === 404) {
                throw IndexNotFoundException::forIndex($index);
            }

            throw new ElasticsearchException($exception->getMessage(), (int) $exception->getCode(), $exception);
        } catch (Throwable $exception) {
            throw new ElasticsearchException($exception->getMessage(), (int) $exception->getCode(), $exception);
        }

        $this->body       = [];
        $this->operations = 0;

        if (($response['errors'] ?? false) === true) {
            throw new ElasticsearchException('Bulk request completed with item errors.');
        }

        return $response;
    }

    /**
     * @param array<string, mixed> $document
     */
    private function queueDocument(string $action, array $document, ?string $id, ?string $index): self
    {
        $meta = ['_index' => $this->resolveIndex($index)];

        if ($id !== null && $id !== '') {
            $meta['_id'] = $id;
        }

        $this->body[] = [$action => $meta];
        $this->body[] = $document;
        $this->operations++;
        $this->flushIfNeeded();

        return $this;
    }

    private function flushIfNeeded(): void
    {
        if (! $this->enabled || $this->operations >= $this->batchSize) {
            $this->flush();
        }
    }

    private function indexFromBody(): string
    {
        foreach ($this->body as $line) {
            foreach ($line as $meta) {
                if (is_array($meta) && isset($meta['_index']) && is_string($meta['_index']) && $meta['_index'] !== '') {
                    return $meta['_index'];
                }
            }
        }

        return $this->defaultIndex !== '' ? $this->defaultIndex : 'bulk';
    }

    private function resolveIndex(?string $index): string
    {
        $index ??= $this->defaultIndex;

        if (trim($index) === '') {
            throw new ElasticsearchException('Index name is required.');
        }

        return $index;
    }
}
