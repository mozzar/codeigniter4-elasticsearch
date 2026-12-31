<?php

declare(strict_types=1);

namespace Tests\Index;

use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;
use Mozzar\Elasticsearch\Index\IndexDefinition;
use Mozzar\Elasticsearch\Index\IndexMapping;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class IndexDefinitionTest extends TestCase
{
    public function testToBodyIncludesSettingsMappingsAndAliases(): void
    {
        $definition = (new IndexDefinition('products'))
            ->settings(['number_of_shards' => 1, 'number_of_replicas' => 0])
            ->mapping((new IndexMapping())->add('title', ['type' => 'text']))
            ->aliases(['products_read' => []]);

        $this->assertSame('products', $definition->name());
        $this->assertEquals([
            'settings' => [
                'number_of_shards'   => 1,
                'number_of_replicas' => 0,
            ],
            'mappings' => [
                'dynamic'    => true,
                'properties' => [
                    'title' => ['type' => 'text'],
                ],
            ],
            'aliases' => [
                'products_read' => (object) [],
            ],
        ], $definition->toBody());
    }

    public function testEmptyNameIsRejected(): void
    {
        $this->expectException(ElasticsearchException::class);
        $this->expectExceptionMessage('cannot be empty');

        new IndexDefinition('  ');
    }
}
