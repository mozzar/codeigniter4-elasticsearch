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
 * Builds term, terms, range, and exists filters.
 */
class FilterBuilder
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $filters = [];

    public function term(string $field, mixed $value): self
    {
        $this->assertField($field);
        $this->filters[] = ['term' => [$field => $value]];

        return $this;
    }

    /**
     * @param list<mixed> $values
     */
    public function terms(string $field, array $values): self
    {
        $this->assertField($field);
        $this->filters[] = ['terms' => [$field => array_values($values)]];

        return $this;
    }

    /**
     * @param array<string, mixed> $conditions
     */
    public function range(string $field, array $conditions): self
    {
        $this->assertField($field);

        if ($conditions === []) {
            throw new ElasticsearchException('Range filter requires at least one condition.');
        }

        $this->filters[] = ['range' => [$field => $conditions]];

        return $this;
    }

    public function exists(string $field): self
    {
        $this->assertField($field);
        $this->filters[] = ['exists' => ['field' => $field]];

        return $this;
    }

    /**
     * @param array<string, mixed> $clause
     */
    public function raw(array $clause): self
    {
        if ($clause === []) {
            throw new ElasticsearchException('Raw filter clause cannot be empty.');
        }

        $this->filters[] = $clause;

        return $this;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function toArray(): array
    {
        return $this->filters;
    }

    private function assertField(string $field): void
    {
        if (trim($field) === '') {
            throw new ElasticsearchException('Filter field cannot be empty.');
        }
    }
}
