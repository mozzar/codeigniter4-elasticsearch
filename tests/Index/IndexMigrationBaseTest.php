<?php

declare(strict_types=1);

namespace Tests\Index;

use CodeIgniter\Database\Migration;
use Mozzar\Elasticsearch\Database\ElasticsearchTrait;
use Mozzar\Elasticsearch\Index\Migration\IndexMigration;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class IndexMigrationBaseTest extends TestCase
{
    public function testIndexMigrationExtendsCodeIgniterMigrationAndUsesTrait(): void
    {
        $this->assertTrue(is_subclass_of(IndexMigration::class, Migration::class));
        $this->assertContains(ElasticsearchTrait::class, class_uses(IndexMigration::class));
    }
}
