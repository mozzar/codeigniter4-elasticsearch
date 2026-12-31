<?php

declare(strict_types=1);

namespace Tests\Client;

use Elastic\Elasticsearch\Client;
use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Client\ClientManager;
use Mozzar\Elasticsearch\Config\Elasticsearch;
use Mozzar\Elasticsearch\Exceptions\ConnectionException;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ClientManagerTest extends TestCase
{
    public function testConnectionIsLazyAndReused(): void
    {
        $manager = $this->manager();

        $first  = $manager->connection('main');
        $second = $manager->connection('main');

        $this->assertInstanceOf(Client::class, $first);
        $this->assertSame($first, $second);
    }

    public function testUnknownConnectionThrows(): void
    {
        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('missing');

        $this->manager()->connection('missing');
    }

    public function testNamedConnectionsAreIndependent(): void
    {
        $config = new Elasticsearch();
        $config->connections['secondary'] = [
            'hosts' => ['http://localhost:9201'],
        ];

        $manager = new ClientManager($config, new ClientFactory());

        $this->assertNotSame(
            $manager->connection('main'),
            $manager->connection('secondary'),
        );
    }

    private function manager(): ClientManager
    {
        return new ClientManager(new Elasticsearch(), new ClientFactory());
    }
}
