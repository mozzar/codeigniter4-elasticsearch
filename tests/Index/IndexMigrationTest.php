<?php

declare(strict_types=1);

namespace Tests\Index;

use CodeIgniter\Database\Migration;
use Mozzar\Elasticsearch\Database\ElasticsearchTrait;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @internal
 */
final class IndexMigrationTest extends TestCase
{
    public function testOrdinaryMigrationCanUseElasticsearchHelpers(): void
    {
        $migration = new class extends Migration {
            use ElasticsearchTrait;

            public function up()
            {
            }

            public function down()
            {
            }
        };

        $this->assertInstanceOf(Migration::class, $migration);

        $reflection = new ReflectionClass($migration);
        $this->assertTrue($reflection->hasMethod('addElasticIndex'));
        $this->assertTrue($reflection->hasMethod('dropElasticIndex'));
        $this->assertTrue($reflection->hasMethod('addElasticFields'));
        $this->assertTrue($reflection->hasMethod('elasticIndexExists'));
        $this->assertTrue($reflection->hasMethod('addElasticTemplate'));
        $this->assertTrue($reflection->hasMethod('dropElasticTemplate'));
    }
}
