<?php

declare(strict_types=1);

namespace Tests\Support;

use Mozzar\Elasticsearch\Support\DocumentSerializer;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class DocumentSerializerTest extends TestCase
{
    public function testSerializeFiltersFieldsAndReadsId(): void
    {
        $serializer = new DocumentSerializer();
        $row        = ['id' => 7, 'title' => 'Guide', 'secret' => 'nope'];

        $this->assertSame(['title' => 'Guide'], $serializer->serialize($row, ['title']));
        $this->assertSame('7', $serializer->id($row, 'id'));
    }
}
