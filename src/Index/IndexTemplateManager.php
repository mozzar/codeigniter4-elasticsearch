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

namespace Mozzar\Elasticsearch\Index;

use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;
use Mozzar\Elasticsearch\Exceptions\IndexNotFoundException;
use Throwable;

/**
 * Creates, reads, and deletes index templates.
 */
class IndexTemplateManager
{
    public function __construct(
        private readonly Client $client,
    ) {
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    public function put(string $name, array $body): array
    {
        return $this->request(
            fn (): array => $this->client->indices()->putIndexTemplate([
                'name' => $name,
                'body' => $body,
            ])->asArray(),
            $name,
        );
    }

    public function exists(string $name): bool
    {
        try {
            return $this->client->indices()->existsIndexTemplate(['name' => $name])->asBool();
        } catch (ClientResponseException $exception) {
            if ($exception->getCode() === 404) {
                return false;
            }

            throw new ElasticsearchException($exception->getMessage(), (int) $exception->getCode(), $exception);
        } catch (Throwable $exception) {
            throw new ElasticsearchException($exception->getMessage(), (int) $exception->getCode(), $exception);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $name): array
    {
        if (! $this->exists($name)) {
            throw IndexNotFoundException::forTemplate($name);
        }

        return $this->request(
            fn (): array => $this->client->indices()->getIndexTemplate(['name' => $name])->asArray(),
            $name,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $name): array
    {
        if (! $this->exists($name)) {
            throw IndexNotFoundException::forTemplate($name);
        }

        return $this->request(
            fn (): array => $this->client->indices()->deleteIndexTemplate(['name' => $name])->asArray(),
            $name,
        );
    }

    /**
     * @param callable(): array<string, mixed> $callback
     *
     * @return array<string, mixed>
     */
    private function request(callable $callback, string $name): array
    {
        try {
            return $callback();
        } catch (ClientResponseException $exception) {
            if ($exception->getCode() === 404) {
                throw IndexNotFoundException::forTemplate($name);
            }

            throw new ElasticsearchException($exception->getMessage(), (int) $exception->getCode(), $exception);
        } catch (IndexNotFoundException|ElasticsearchException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new ElasticsearchException($exception->getMessage(), (int) $exception->getCode(), $exception);
        }
    }
}
