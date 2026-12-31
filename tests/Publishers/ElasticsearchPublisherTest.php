<?php

declare(strict_types=1);

namespace Tests\Publishers;

use Mozzar\Elasticsearch\Publishers\ElasticsearchPublisher;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ElasticsearchPublisherTest extends TestCase
{
    public function testPublishCopiesApplicationConfig(): void
    {
        $destination = WRITEPATH . 'published-config';

        if (! is_dir($destination)) {
            mkdir($destination, 0777, true);
        }

        $target = $destination . DIRECTORY_SEPARATOR . 'Elasticsearch.php';

        if (is_file($target)) {
            unlink($target);
        }

        $publisher = new ElasticsearchPublisher(null, $destination);
        $published = $publisher->publish();

        $this->assertTrue($published, implode("\n", array_map(
            static fn ($error): string => $error->getMessage(),
            $publisher->getErrors(),
        )));
        $this->assertFileExists($target);
        $this->assertStringContainsString('namespace Config;', (string) file_get_contents($target));
        $this->assertStringContainsString('class Elasticsearch extends BaseElasticsearch', (string) file_get_contents($target));

        unlink($target);
        rmdir($destination);
    }
}
