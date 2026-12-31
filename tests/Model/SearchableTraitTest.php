<?php

declare(strict_types=1);

namespace Tests\Model;

use PHPUnit\Framework\TestCase;
use Tests\Support\Models\ProductModel;

/**
 * @internal
 */
final class SearchableTraitTest extends TestCase
{
    public function testSearchMetadataComesFromModelProperties(): void
    {
        $model = new ProductModel();

        $this->assertSame('ci4_es_products', $model->searchIndex());
        $this->assertSame('', $model->searchConnection());
        $this->assertSame('id', $model->searchPrimaryKey());
        $this->assertSame([], $model->searchFields());
    }
}
