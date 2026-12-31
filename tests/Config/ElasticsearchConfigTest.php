<?php

declare(strict_types=1);

namespace Tests\Config;

use Mozzar\Elasticsearch\Config\Elasticsearch;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ElasticsearchConfigTest extends TestCase
{
    public function testDefaultConnectionPointsToMain(): void
    {
        $config = new Elasticsearch();

        $this->assertSame('main', $config->default);
        $this->assertArrayHasKey('main', $config->connections);
        $this->assertSame(['http://localhost:9200'], $config->connections['main']['hosts']);
        $this->assertSame('', $config->connections['main']['password']);
        $this->assertSame('', $config->connections['main']['apiKey']);
        $this->assertSame('', $config->connections['main']['sslCert']);
        $this->assertTrue($config->connections['main']['sslVerification']);
        $this->assertSame(30, $config->connections['main']['timeout']);
        $this->assertSame(2, $config->connections['main']['retries']);
        $this->assertTrue($config->sync['enabled']);
        $this->assertSame('outbox', $config->sync['mode']);
        $this->assertTrue($config->bulk['enabled']);
        $this->assertSame(500, $config->bulk['batch_size']);
    }
}
