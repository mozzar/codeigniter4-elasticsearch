<?php

declare(strict_types=1);

namespace Tests\Config;

use Mozzar\Elasticsearch\Config\Elasticsearch;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ElasticsearchEnvTest extends TestCase
{
    public function testConfigReadsCodeIgniterEnvironmentValues(): void
    {
        $previousIndex   = $_ENV['elasticsearch.defaultIndex'] ?? null;
        $previousTimeout = $_ENV['elasticsearch.connections.main.timeout'] ?? null;

        $_ENV['elasticsearch.defaultIndex'] = 'catalog';
        $_ENV['elasticsearch.connections.main.timeout'] = '12';

        try {
            $config = new Elasticsearch();

            $this->assertSame('catalog', $config->defaultIndex);
            $this->assertSame(12, $config->connections['main']['timeout']);
        } finally {
            if ($previousIndex === null) {
                unset($_ENV['elasticsearch.defaultIndex']);
            } else {
                $_ENV['elasticsearch.defaultIndex'] = $previousIndex;
            }

            if ($previousTimeout === null) {
                unset($_ENV['elasticsearch.connections.main.timeout']);
            } else {
                $_ENV['elasticsearch.connections.main.timeout'] = $previousTimeout;
            }
        }
    }
}
