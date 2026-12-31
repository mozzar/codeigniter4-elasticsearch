<?php

declare(strict_types=1);

namespace Tests\Support;

use Mozzar\Elasticsearch\Exceptions\SynchronizationException;
use Mozzar\Elasticsearch\Support\DocumentSerializer;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class DocumentSerializerMissingIdTest extends TestCase
{
    public function testMissingPrimaryKeyThrows(): void
    {
        $this->expectException(SynchronizationException::class);
        $this->expectExceptionMessage('primary key');

        (new DocumentSerializer())->id(['title' => 'Guide'], 'id');
    }
}
