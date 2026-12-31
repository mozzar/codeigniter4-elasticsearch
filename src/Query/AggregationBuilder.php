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
 * Builds terms and metric aggregations.
 */
class AggregationBuilder
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $aggregations = [];

    public function terms(string $name, string $field, int $size = 10): self
    {
        $this->assertName($name);
        $this->assertField($field);

        if ($size < 1) {
            throw new ElasticsearchException('Terms aggregation size must be at least 1.');
        }

        $this->aggregations[$name] = [
            'terms' => [
                'field' => $field,
                'size'  => $size,
            ],
        ];

        return $this;
    }

    public function avg(string $name, string $field): self
    {
        return $this->metric($name, 'avg', $field);
    }

    public function sum(string $name, string $field): self
    {
        return $this->metric($name, 'sum', $field);
    }

    public function min(string $name, string $field): self
    {
        return $this->metric($name, 'min', $field);
    }

    public function max(string $name, string $field): self
    {
        return $this->metric($name, 'max', $field);
    }

    public function cardinality(string $name, string $field): self
    {
        return $this->metric($name, 'cardinality', $field);
    }

    /**
     * @param array<string, mixed> $definition
     */
    public function raw(string $name, array $definition): self
    {
        $this->assertName($name);

        if ($definition === []) {
            throw new ElasticsearchException('Raw aggregation cannot be empty.');
        }

        $this->aggregations[$name] = $definition;

        return $this;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function toArray(): array
    {
        return $this->aggregations;
    }

    private function metric(string $name, string $type, string $field): self
    {
        $this->assertName($name);
        $this->assertField($field);
        $this->aggregations[$name] = [$type => ['field' => $field]];

        return $this;
    }

    private function assertName(string $name): void
    {
        if (trim($name) === '') {
            throw new ElasticsearchException('Aggregation name cannot be empty.');
        }
    }

    private function assertField(string $field): void
    {
        if (trim($field) === '') {
            throw new ElasticsearchException('Aggregation field cannot be empty.');
        }
    }
}
