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

/**
 * Builds an Elasticsearch mapping body.
 */
class IndexMapping
{
    /**
     * @param array<string, array<string, mixed>> $properties
     * @param array<string, mixed>                $options Extra mapping keys such as `_meta` or `runtime`
     */
    public function __construct(
        private array $properties = [],
        private bool|string $dynamic = true,
        private array $options = [],
    ) {
    }

    /**
     * @param array<string, mixed> $definition
     */
    public function add(string $field, array $definition): self
    {
        $this->properties[$field] = $definition;

        return $this;
    }

    public function dynamic(bool|string $dynamic): self
    {
        $this->dynamic = $dynamic;

        return $this;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function options(array $options): self
    {
        $this->options = $options;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function extraOptions(): array
    {
        return $this->options;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function properties(): array
    {
        return $this->properties;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_merge($this->options, [
            'dynamic'    => $this->dynamic,
            'properties' => $this->properties === [] ? (object) [] : $this->properties,
        ]);
    }
}
