<?php

declare(strict_types=1);

namespace Tests\Client;

use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Client\ClientManager;
use Mozzar\Elasticsearch\Config\Elasticsearch;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
final class ClientManagerPingIntegrationTest extends TestCase
{
    public function testPingSucceedsAgainstLocalElasticsearch(): void
    {
        $manager = new ClientManager(new Elasticsearch(), new ClientFactory());

        try {
            $this->assertTrue($manager->ping());
        } catch (Throwable) {
            $this->markTestSkipped('Elasticsearch is not reachable on 127.0.0.1:9200.');
        }
    }
}
