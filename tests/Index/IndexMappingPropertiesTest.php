<?php

declare(strict_types=1);

namespace Tests\Index;

use Mozzar\Elasticsearch\Index\IndexDefinition;
use Mozzar\Elasticsearch\Index\IndexMapping;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class IndexMappingPropertiesTest extends TestCase
{
    public function testPropertiesReturnsAddedFields(): void
    {
        $mapping = (new IndexMapping())->add('title', ['type' => 'text']);

        $this->assertSame(['title' => ['type' => 'text']], $mapping->properties());
    }

    public function testEmptyDefinitionBodyIsEmpty(): void
    {
        $this->assertSame([], (new IndexDefinition('products'))->toBody());
    }
}
