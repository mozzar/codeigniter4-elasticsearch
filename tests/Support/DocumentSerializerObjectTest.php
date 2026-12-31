<?php

declare(strict_types=1);

namespace Tests\Support;

use Mozzar\Elasticsearch\Support\DocumentSerializer;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class DocumentSerializerObjectTest extends TestCase
{
    public function testObjectRowsAreSerialized(): void
    {
        $row = new class {
            public int $id = 9;

            public string $title = 'Object';

            /**
             * @return array<string, mixed>
             */
            public function toArray(): array
            {
                return [
                    'id'    => $this->id,
                    'title' => $this->title,
                ];
            }
        };

        $serializer = new DocumentSerializer();

        $this->assertSame(['id' => 9, 'title' => 'Object'], $serializer->serialize($row));
        $this->assertSame('9', $serializer->id($row, 'id'));
    }
}
