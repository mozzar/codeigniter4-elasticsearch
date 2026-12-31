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

use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;

/**
 * Collects bool query clauses, sorting, pagination, and aggregations.
 */
class SearchQuery
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $must = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $filter = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $should = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $mustNot = [];

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $aggregations = [];

    /**
     * @var list<array<string, mixed>|string>
     */
    private array $sort = [];

    /**
     * @var list<string>|bool|null
     */
    private array|bool|null $source = null;

    private int $from = 0;

    private int $size = 10;

    /**
     * @param array<string, mixed> $clause
     */
    public function must(array $clause): self
    {
        $this->must[] = $this->assertClause($clause);

        return $this;
    }

    /**
     * @param array<string, mixed> $clause
     */
    public function filter(array $clause): self
    {
        $this->filter[] = $this->assertClause($clause);

        return $this;
    }

    /**
     * @param list<array<string, mixed>> $clauses
     */
    public function filters(array $clauses): self
    {
        foreach ($clauses as $clause) {
            $this->filter($clause);
        }

        return $this;
    }

    /**
     * @param array<string, mixed> $clause
     */
    public function should(array $clause): self
    {
        $this->should[] = $this->assertClause($clause);

        return $this;
    }

    /**
     * @param array<string, mixed> $clause
     */
    public function mustNot(array $clause): self
    {
        $this->mustNot[] = $this->assertClause($clause);

        return $this;
    }

    /**
     * @param array<string, array<string, mixed>> $aggregations
     */
    public function aggregations(array $aggregations): self
    {
        $this->aggregations = $aggregations;

        return $this;
    }

    public function sort(string $field, string $direction = 'asc'): self
    {
        if (trim($field) === '') {
            throw new ElasticsearchException('Sort field cannot be empty.');
        }

        $direction = strtolower($direction);

        if (! in_array($direction, ['asc', 'desc'], true)) {
            throw new ElasticsearchException('Sort direction must be asc or desc.');
        }

        $this->sort[] = [$field => ['order' => $direction]];

        return $this;
    }

    public function from(int $from): self
    {
        if ($from < 0) {
            throw new ElasticsearchException('Search offset cannot be negative.');
        }

        $this->from = $from;

        return $this;
    }

    public function size(int $size): self
    {
        if ($size < 0) {
            throw new ElasticsearchException('Search size cannot be negative.');
        }

        $this->size = $size;

        return $this;
    }

    public function currentSize(): int
    {
        return $this->size;
    }

    /**
     * @param list<string>|bool $source
     */
    public function source(array|bool $source): self
    {
        $this->source = $source;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toBody(): array
    {
        $body = [
            'query' => $this->buildQuery(),
            'from'  => $this->from,
            'size'  => $this->size,
        ];

        if ($this->sort !== []) {
            $body['sort'] = $this->sort;
        }

        if ($this->aggregations !== []) {
            $body['aggs'] = $this->aggregations;
        }

        if ($this->source !== null) {
            $body['_source'] = $this->source;
        }

        return $body;
    }

    /**
     * @return array<string, mixed>
     */
    public function toCountBody(): array
    {
        return [
            'query' => $this->buildQuery(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildQuery(): array
    {
        if ($this->must === [] && $this->filter === [] && $this->should === [] && $this->mustNot === []) {
            return ['match_all' => (object) []];
        }

        $bool = [];

        if ($this->must !== []) {
            $bool['must'] = $this->must;
        }

        if ($this->filter !== []) {
            $bool['filter'] = $this->filter;
        }

        if ($this->should !== []) {
            $bool['should'] = $this->should;
        }

        if ($this->mustNot !== []) {
            $bool['must_not'] = $this->mustNot;
        }

        return ['bool' => $bool];
    }

    /**
     * @param array<string, mixed> $clause
     *
     * @return array<string, mixed>
     */
    private function assertClause(array $clause): array
    {
        if ($clause === []) {
            throw new ElasticsearchException('Query clause cannot be empty.');
        }

        return $clause;
    }
}
