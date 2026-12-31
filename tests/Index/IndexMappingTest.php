<?php

declare(strict_types=1);

namespace Tests\Index;

use Mozzar\Elasticsearch\Index\IndexMapping;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class IndexMappingTest extends TestCase
{
    public function testAddFieldAndExportMapping(): void
    {
        $mapping = (new IndexMapping())
            ->add('title', ['type' => 'text'])
            ->add('sku', ['type' => 'keyword'])
            ->dynamic('strict');

        $this->assertSame([
            'dynamic'    => 'strict',
            'properties' => [
                'title' => ['type' => 'text'],
                'sku'   => ['type' => 'keyword'],
            ],
        ], $mapping->toArray());
    }

    public function testEmptyPropertiesAreEncodedAsObject(): void
    {
        $this->assertEquals([
            'dynamic'    => true,
            'properties' => (object) [],
        ], (new IndexMapping())->toArray());
    }

    public function testExtraMappingOptionsArePreserved(): void
    {
        $mapping = (new IndexMapping(['title' => ['type' => 'text']], true, [
            '_meta' => ['source' => 'products'],
        ]));

        $this->assertSame(['source' => 'products'], $mapping->extraOptions()['_meta']);
        $this->assertSame(['source' => 'products'], $mapping->toArray()['_meta']);
    }
}
