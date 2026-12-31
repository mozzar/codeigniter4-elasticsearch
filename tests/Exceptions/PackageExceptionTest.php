<?php

declare(strict_types=1);

namespace Tests\Exceptions;

use Mozzar\Elasticsearch\Exceptions\ConnectionException;
use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;
use Mozzar\Elasticsearch\Exceptions\IndexNotFoundException;
use Mozzar\Elasticsearch\Exceptions\SynchronizationException;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class PackageExceptionTest extends TestCase
{
    public function testPackageExceptionsShareBaseType(): void
    {
        $this->assertInstanceOf(ElasticsearchException::class, new ConnectionException('offline'));
        $this->assertInstanceOf(ElasticsearchException::class, new SynchronizationException('failed'));
        $this->assertInstanceOf(ElasticsearchException::class, IndexNotFoundException::forIndex('products'));
    }
}
