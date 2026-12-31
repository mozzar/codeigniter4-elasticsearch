<?php

declare(strict_types=1);

namespace Tests\Client;

use Elastic\Elasticsearch\Client;
use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Exceptions\ConnectionException;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ClientFactoryTest extends TestCase
{
    public function testCreateReturnsOfficialClient(): void
    {
        $client = (new ClientFactory())->create([
            'hosts' => ['http://localhost:9200'],
        ]);

        $this->assertInstanceOf(Client::class, $client);
    }

    public function testCreateAcceptsTimeout(): void
    {
        $client = (new ClientFactory())->create([
            'hosts'   => ['http://localhost:9200'],
            'timeout' => 15,
        ]);

        $this->assertInstanceOf(Client::class, $client);
    }

    public function testCreateAcceptsAuthenticationAndTlsOptions(): void
    {
        $client = (new ClientFactory())->create([
            'hosts'    => ['https://localhost:9200'],
            'username' => 'elastic',
            'password' => 'secret',
            'apiKey'   => 'encoded-key',
            'sslCert'  => '',
            'sslKey'   => 'client.key',
            'caBundle' => '',
            'sslVerification' => 'false',
            'retries'  => 1,
        ]);

        $this->assertInstanceOf(Client::class, $client);
    }

    public function testCreateRequiresHosts(): void
    {
        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('at least one host');

        (new ClientFactory())->create([
            'hosts' => [],
        ]);
    }
}
