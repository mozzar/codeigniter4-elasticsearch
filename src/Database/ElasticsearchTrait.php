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

namespace Mozzar\Elasticsearch\Database;

use Mozzar\Elasticsearch\Config\Elasticsearch;
use Mozzar\Elasticsearch\Config\Services;
use Mozzar\Elasticsearch\Exceptions\IndexNotFoundException;
use Mozzar\Elasticsearch\Index\IndexDefinition;
use Mozzar\Elasticsearch\Index\IndexManager;
use Mozzar\Elasticsearch\Index\IndexMapping;
use Mozzar\Elasticsearch\Index\IndexTemplateManager;

/**
 * Elasticsearch helpers for ordinary CodeIgniter migrations.
 *
 * Use this trait on CodeIgniter\Database\Migration and call methods such
 * as addElasticIndex() from up() and down().
 */
trait ElasticsearchTrait
{
    /**
     * Named Elasticsearch connection. Empty uses the default connection.
     */
    protected ?string $elasticsearch = null;

    public function addElasticIndex(IndexDefinition|string $index, bool $ifNotExists = true): void
    {
        $definition = $index instanceof IndexDefinition ? $index : new IndexDefinition($index);
        $indices    = $this->elasticIndices();

        if ($ifNotExists && $indices->exists($definition->name())) {
            return;
        }

        $indices->create($definition);
    }

    public function dropElasticIndex(string $index, bool $ifExists = true): void
    {
        $indices = $this->elasticIndices();

        if ($ifExists && ! $indices->exists($index)) {
            return;
        }

        $indices->delete($index);
    }

    /**
     * @param array<string, mixed>|IndexMapping $mapping
     */
    public function addElasticFields(string $index, array|IndexMapping $mapping): void
    {
        $indices = $this->elasticIndices();

        if (! $indices->exists($index)) {
            throw IndexNotFoundException::forIndex($index);
        }

        $indices->putMapping($index, $mapping);
    }

    public function elasticIndexExists(string $index): bool
    {
        return $this->elasticIndices()->exists($index);
    }

    /**
     * @param array<string, mixed> $body
     */
    public function addElasticTemplate(string $name, array $body): void
    {
        $this->elasticTemplates()->put($name, $body);
    }

    public function dropElasticTemplate(string $name, bool $ifExists = true): void
    {
        $templates = $this->elasticTemplates();

        if ($ifExists && ! $templates->exists($name)) {
            return;
        }

        $templates->delete($name);
    }

    protected function elasticIndices(): IndexManager
    {
        $connection = $this->elasticConnection();
        $service    = function_exists('service') ? service('elasticsearchIndices', $connection) : null;

        return $service instanceof IndexManager
            ? $service
            : Services::elasticsearchIndices($connection);
    }

    protected function elasticTemplates(): IndexTemplateManager
    {
        $connection = $this->elasticConnection();
        $service    = function_exists('service') ? service('elasticsearchTemplates', $connection) : null;

        return $service instanceof IndexTemplateManager
            ? $service
            : Services::elasticsearchTemplates($connection);
    }

    protected function elasticConnection(): string
    {
        if (is_string($this->elasticsearch) && $this->elasticsearch !== '') {
            return $this->elasticsearch;
        }

        $config = config('Elasticsearch');

        if (! $config instanceof Elasticsearch) {
            $config = config(Elasticsearch::class);
        }

        return $config->default;
    }
}
