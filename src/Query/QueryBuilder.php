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

namespace Mozzar\Elasticsearch\Query;

use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;
use Mozzar\Elasticsearch\Exceptions\IndexNotFoundException;
use Throwable;

/**
 * Fluent search helper used by service('elasticsearchQuery').
 */
class QueryBuilder
{
    private SearchQuery $query;

    private string $index;

    public function __construct(
        private readonly Client $client,
        string $defaultIndex = '',
    ) {
        $this->query = new SearchQuery();
        $this->index = $defaultIndex;
    }

    public function index(string $index): self
    {
        if (trim($index) === '') {
            throw new ElasticsearchException('Index name cannot be empty.');
        }

        $this->index = $index;

        return $this;
    }

    public function match(string $field, mixed $value): self
    {
        $this->query->must(['match' => [$field => $value]]);

        return $this;
    }

    /**
     * @param list<string> $fields
     * @param array<string, mixed> $options
     */
    public function multiMatch(string $value, array $fields, array $options = []): self
    {
        if ($fields === []) {
            throw new ElasticsearchException('multiMatch requires at least one field.');
        }

        $this->query->must([
            'multi_match' => array_merge([
                'query'  => $value,
                'fields' => array_values($fields),
            ], $options),
        ]);

        return $this;
    }

    public function term(string $field, mixed $value): self
    {
        $this->query->filter(['term' => [$field => $value]]);

        return $this;
    }

    public function where(string $field, mixed $value): self
    {
        return $this->term($field, $value);
    }

    /**
     * @param callable(FilterBuilder): mixed|FilterBuilder|array<string, mixed> $filter
     */
    public function filter(callable|FilterBuilder|array $filter): self
    {
        if (is_callable($filter)) {
            $builder = new FilterBuilder();
            $filter($builder);
            $this->query->filters($builder->toArray());

            return $this;
        }

        if ($filter instanceof FilterBuilder) {
            $this->query->filters($filter->toArray());

            return $this;
        }

        $this->query->filter($filter);

        return $this;
    }

    public function mustNot(string $field, mixed $value): self
    {
        $this->query->mustNot(['term' => [$field => $value]]);

        return $this;
    }

    public function should(string $field, mixed $value): self
    {
        $this->query->should(['match' => [$field => $value]]);

        return $this;
    }

    /**
     * @param callable(AggregationBuilder): mixed|AggregationBuilder|array<string, array<string, mixed>> $aggregations
     */
    public function aggregations(callable|AggregationBuilder|array $aggregations): self
    {
        if (is_callable($aggregations)) {
            $builder = new AggregationBuilder();
            $aggregations($builder);
            $this->query->aggregations($builder->toArray());

            return $this;
        }

        if ($aggregations instanceof AggregationBuilder) {
            $this->query->aggregations($aggregations->toArray());

            return $this;
        }

        $this->query->aggregations($aggregations);

        return $this;
    }

    public function sort(string $field, string $direction = 'asc'): self
    {
        $this->query->sort($field, $direction);

        return $this;
    }

    public function orderBy(string $field, string $direction = 'asc'): self
    {
        return $this->sort($field, $direction);
    }

    public function limit(int $size): self
    {
        $this->query->size($size);

        return $this;
    }

    public function offset(int $from): self
    {
        $this->query->from($from);

        return $this;
    }

    /**
     * @param list<string>|bool $source
     */
    public function source(array|bool $source): self
    {
        $this->query->source($source);

        return $this;
    }

    public function toSearchQuery(): SearchQuery
    {
        return $this->query;
    }

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $index = $this->resolveIndex();

        return $this->request(
            fn (): array => $this->client->search([
                'index' => $index,
                'body'  => $this->query->toBody(),
            ])->asArray(),
            $index,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function hits(): array
    {
        $response = $this->get();
        $hits     = $response['hits']['hits'] ?? [];
        $result   = [];

        foreach ($hits as $hit) {
            $source           = is_array($hit['_source'] ?? null) ? $hit['_source'] : [];
            $source['_id']    = $hit['_id'] ?? null;
            $source['_score'] = $hit['_score'] ?? null;
            $result[]       = $source;
        }

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function first(): ?array
    {
        $size = $this->query->currentSize();
        $this->limit(1);

        try {
            $hits = $this->hits();
        } finally {
            $this->limit($size);
        }

        return $hits[0] ?? null;
    }

    public function count(): int
    {
        $index = $this->resolveIndex();
        $response = $this->request(
            fn (): array => $this->client->count([
                'index' => $index,
                'body'  => $this->query->toCountBody(),
            ])->asArray(),
            $index,
        );

        return (int) ($response['count'] ?? 0);
    }

    private function resolveIndex(): string
    {
        if (trim($this->index) === '') {
            throw new ElasticsearchException('Index name is required.');
        }

        return $this->index;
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
