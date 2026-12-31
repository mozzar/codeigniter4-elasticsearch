<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use Mozzar\Elasticsearch\Database\ElasticsearchTrait;
use Mozzar\Elasticsearch\Index\IndexDefinition;
use Mozzar\Elasticsearch\Index\IndexMapping;

class CreateMigrationProbeIndex extends Migration
{
    use ElasticsearchTrait;

    public function up()
    {
        $this->addElasticIndex(
            (new IndexDefinition('ci4_es_migration_probe'))
                ->settings(['number_of_shards' => 1, 'number_of_replicas' => 0])
                ->mapping((new IndexMapping())->add('title', ['type' => 'text'])),
        );
    }

    public function down()
    {
        $this->dropElasticIndex('ci4_es_migration_probe');
    }
}
