<?php

declare(strict_types=1);

namespace Tests\Exceptions;

use Mozzar\Elasticsearch\Exceptions\IndexNotFoundException;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class IndexNotFoundExceptionTest extends TestCase
{
    public function testForIndexIncludesIndexName(): void
    {
        $exception = IndexNotFoundException::forIndex('products');

        $this->assertSame('Elasticsearch index "products" was not found.', $exception->getMessage());
    }

    public function testForTemplateIncludesTemplateName(): void
    {
        $exception = IndexNotFoundException::forTemplate('products_template');

        $this->assertSame('Elasticsearch index template "products_template" was not found.', $exception->getMessage());
    }
}
