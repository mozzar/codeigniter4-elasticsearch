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

use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;

/**
 * Collects index settings, mappings, and aliases for index creation.
 */
class IndexDefinition
{
    /**
     * @param array<string, mixed>                $settings
     * @param array<string, array<string, mixed>> $aliases
     */
    public function __construct(
        private readonly string $name,
        private array $settings = [],
        private ?IndexMapping $mapping = null,
        private array $aliases = [],
    ) {
        if (trim($this->name) === '') {
            throw new ElasticsearchException('Index name cannot be empty.');
        }
    }

    public function name(): string
    {
        return $this->name;
    }

    /**
     * @param array<string, mixed> $settings
     */
    public function settings(array $settings): self
    {
        $this->settings = $settings;

        return $this;
    }

    public function mapping(IndexMapping $mapping): self
    {
        $this->mapping = $mapping;

        return $this;
    }

    /**
     * @param array<string, array<string, mixed>> $aliases
     */
    public function aliases(array $aliases): self
    {
        $this->aliases = $aliases;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toBody(): array
    {
        $body = [];

        if ($this->settings !== []) {
            $body['settings'] = $this->settings;
        }

        if ($this->mapping !== null) {
            $body['mappings'] = $this->mapping->toArray();
        }

        if ($this->aliases !== []) {
            $aliases = [];

            foreach ($this->aliases as $name => $alias) {
                $aliases[$name] = $alias === [] ? (object) [] : $alias;
            }

            $body['aliases'] = $aliases;
        }

        return $body;
    }
}
