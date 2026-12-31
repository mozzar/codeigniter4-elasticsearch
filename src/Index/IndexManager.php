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
 * Creates, inspects, refreshes, and deletes Elasticsearch indices.
 */
class IndexManager
{
    public function __construct(
        private readonly Client $client,
        private readonly string $defaultIndex = '',
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function create(IndexDefinition|string $index): array
    {
        $definition = $index instanceof IndexDefinition ? $index : new IndexDefinition($index);
        $params     = ['index' => $definition->name()];
        $body       = $definition->toBody();

        if ($body !== []) {
            $params['body'] = $body;
        }

        return $this->request(
            fn (): array => $this->client->indices()->create($params)->asArray(),
            $definition->name(),
        );
    }

    public function exists(string $index): bool
    {
        try {
            return $this->client->indices()->exists(['index' => $index])->asBool();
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
    public function get(string $index): array
    {
        $this->assertExists($index);

        return $this->request(
            fn (): array => $this->client->indices()->get(['index' => $index])->asArray(),
            $index,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $index): array
    {
        $this->assertExists($index);

        return $this->request(
            fn (): array => $this->client->indices()->delete(['index' => $index])->asArray(),
            $index,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function refresh(?string $index = null): array
    {
        $index = $this->resolveIndex($index);
        $this->assertExists($index);

        return $this->request(
            fn (): array => $this->client->indices()->refresh(['index' => $index])->asArray(),
            $index,
        );
    }

    /**
     * @param array<string, mixed>|IndexMapping $mapping
     *
     * @return array<string, mixed>
     */
    public function putMapping(string $index, array|IndexMapping $mapping): array
    {
        $this->assertExists($index);
        $body = $mapping instanceof IndexMapping ? $mapping->toArray() : $mapping;

        return $this->request(
            fn (): array => $this->client->indices()->putMapping([
                'index' => $index,
                'body'  => $body,
            ])->asArray(),
            $index,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getMapping(string $index): array
    {
        $this->assertExists($index);

        return $this->request(
            fn (): array => $this->client->indices()->getMapping(['index' => $index])->asArray(),
            $index,
        );
    }

    public function definition(string $index): IndexDefinition
    {
        $info     = $this->get($index);
        $data     = is_array($info[$index] ?? null) ? $info[$index] : [];
        $settings = $this->writableSettings(is_array($data['settings'] ?? null) ? $data['settings'] : []);
        $mapping  = is_array($data['mappings'] ?? null) ? $data['mappings'] : [];
        $aliases  = [];

        foreach (is_array($data['aliases'] ?? null) ? $data['aliases'] : [] as $name => $alias) {
            if (is_string($name)) {
                $aliases[$name] = is_array($alias) ? $alias : [];
            }
        }

        $definition = new IndexDefinition($index, $settings, null, $aliases);

        if ($mapping !== []) {
            $properties = is_array($mapping['properties'] ?? null) ? $mapping['properties'] : [];
            $dynamic    = $mapping['dynamic'] ?? true;
            $options    = $mapping;
            unset($options['properties'], $options['dynamic']);
            $definition->mapping(new IndexMapping(
                $properties,
                is_bool($dynamic) || is_string($dynamic) ? $dynamic : true,
                $options,
            ));
        }

        return $definition;
    }

    /**
     * @return array<string, mixed>
     */
    public function recreate(string $index): array
    {
        $definition = $this->exists($index) ? $this->definition($index) : new IndexDefinition($index);

        if ($this->exists($index)) {
            $this->delete($index);
        }

        return $this->create($definition);
    }

    /**
     * Removes documents from the index and keeps the index itself.
     *
     * @return array<string, mixed>
     */
    public function clear(string $index): array
    {
        $this->assertExists($index);

        return $this->request(
            fn (): array => $this->client->deleteByQuery([
                'index'     => $index,
                'refresh'   => true,
                'conflicts' => 'proceed',
                'body'      => [
                    'query' => [
                        'match_all' => (object) [],
                    ],
                ],
            ])->asArray(),
            $index,
        );
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return array<string, mixed>
     */
    private function writableSettings(array $settings): array
    {
        $index = is_array($settings['index'] ?? null) ? $settings['index'] : $settings;
        $keep  = [];

        foreach (['number_of_shards', 'number_of_replicas', 'refresh_interval', 'analysis', 'max_result_window', 'codec'] as $key) {
            if (array_key_exists($key, $index)) {
                $keep[$key] = $index[$key];
            }
        }

        return $keep;
    }

    private function resolveIndex(?string $index): string
    {
        $index ??= $this->defaultIndex;

        if (trim($index) === '') {
            throw new ElasticsearchException('Index name is required.');
        }

        return $index;
    }

    private function assertExists(string $index): void
    {
        if (! $this->exists($index)) {
            throw IndexNotFoundException::forIndex($index);
        }
    }

    /**
     * @param callable(): array<string, mixed> $callback
     *
     * @return array<string, mixed>
     */
    private function request(callable $callback, string $index): array
    {
        try {
            return $callback();
        } catch (ClientResponseException $exception) {
            if ($exception->getCode() === 404) {
                throw IndexNotFoundException::forIndex($index);
            }

            throw new ElasticsearchException($exception->getMessage(), (int) $exception->getCode(), $exception);
        } catch (IndexNotFoundException|ElasticsearchException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new ElasticsearchException($exception->getMessage(), (int) $exception->getCode(), $exception);
        }
    }
}
