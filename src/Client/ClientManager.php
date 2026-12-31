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

namespace Mozzar\Elasticsearch\Client;

use Elastic\Elasticsearch\Client;
use Mozzar\Elasticsearch\Config\Elasticsearch as ElasticsearchConfig;
use Mozzar\Elasticsearch\Exceptions\ConnectionException;

/**
 * Keeps one official client per named connection.
 */
class ClientManager
{
    /**
     * @var array<string, Client>
     */
    private array $clients = [];

    public function __construct(
        private readonly ElasticsearchConfig $config,
        private readonly ClientFactory $factory,
    ) {
    }

    public function connection(?string $name = null): Client
    {
        $name ??= $this->config->default;

        if (! isset($this->clients[$name])) {
            $this->clients[$name] = $this->factory->create($this->connectionConfig($name));
        }

        return $this->clients[$name];
    }

    /**
     * @return array<string, mixed>
     */
    public function connectionConfig(string $name): array
    {
        if (! isset($this->config->connections[$name]) || ! is_array($this->config->connections[$name])) {
            throw new ConnectionException(sprintf('Elasticsearch connection "%s" is not configured.', $name));
        }

        return $this->config->connections[$name];
    }

    public function ping(?string $name = null): bool
    {
        return $this->connection($name)->ping()->asBool();
    }
}
