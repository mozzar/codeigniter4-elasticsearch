<?php

declare(strict_types=1);

namespace Tests\Model;

use Mozzar\Elasticsearch\Model\ElasticsearchModel;
use Mozzar\Elasticsearch\Model\SearchableModel;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Tests\Support\Models\ProductModel;

/**
 * @internal
 */
final class SearchableModelTest extends TestCase
{
    public function testElasticsearchModelExtendsSearchableModel(): void
    {
        $this->assertTrue(is_subclass_of(ElasticsearchModel::class, SearchableModel::class));
        $this->assertInstanceOf(SearchableModel::class, new ProductModel());
    }

    public function testModelCallbacksAreRegistered(): void
    {
        $model      = new ProductModel();
        $reflection = new ReflectionClass($model);

        $afterInsert      = $reflection->getProperty('afterInsert');
        $afterUpdate      = $reflection->getProperty('afterUpdate');
        $beforeDelete     = $reflection->getProperty('beforeDelete');
        $afterDelete      = $reflection->getProperty('afterDelete');
        $afterInsertBatch = $reflection->getProperty('afterInsertBatch');

        $this->assertContains('syncElasticsearchAfterInsert', $afterInsert->getValue($model));
        $this->assertContains('syncElasticsearchAfterUpdate', $afterUpdate->getValue($model));
        $this->assertContains('syncElasticsearchBeforeDelete', $beforeDelete->getValue($model));
        $this->assertContains('syncElasticsearchAfterDelete', $afterDelete->getValue($model));
        $this->assertContains('syncElasticsearchAfterInsertBatch', $afterInsertBatch->getValue($model));
    }

    public function testSearchFallsBackToTableName(): void
    {
        $model = new class extends SearchableModel {
            protected $table      = 'catalog_items';
            protected $primaryKey = 'id';
        };

        $this->assertSame('catalog_items', $model->searchIndex());
    }
}
