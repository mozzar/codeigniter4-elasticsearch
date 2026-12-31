<?php

declare(strict_types=1);

namespace Tests\Support;

use Mozzar\Elasticsearch\Exceptions\SynchronizationException;
use Mozzar\Elasticsearch\Support\ModelResolver;
use PHPUnit\Framework\TestCase;
use Tests\Support\Models\ProductModel;

/**
 * @internal
 */
final class ModelResolverTest extends TestCase
{
    public function testResolveReturnsModelInstanceFromClassName(): void
    {
        $model = (new ModelResolver())->resolve(ProductModel::class);

        $this->assertInstanceOf(ProductModel::class, $model);
    }

    public function testResolveRejectsUnknownClass(): void
    {
        $this->expectException(SynchronizationException::class);
        $this->expectExceptionMessage('was not found');

        (new ModelResolver())->resolve('App\\Models\\MissingModel');
    }
}
