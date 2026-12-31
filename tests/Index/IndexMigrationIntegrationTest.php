<?php

declare(strict_types=1);

namespace Tests\Index;

use CodeIgniter\Config\Services as FrameworkServices;
use Config\Database;
use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Config\Services;
use Mozzar\Elasticsearch\Index\IndexManager;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
final class IndexMigrationIntegrationTest extends TestCase
{
    private const INDEX = 'ci4_es_migration_probe';

    private IndexManager $indices;

    protected function setUp(): void
    {
        Services::resetElasticsearch();
        FrameworkServices::resetSingle('migrations');

        $client = (new ClientFactory())->create([
            'hosts'   => ['http://127.0.0.1:9200'],
            'retries' => 1,
            'timeout' => 30,
        ]);

        try {
            if (! $client->ping()->asBool()) {
                $this->markTestSkipped('Elasticsearch is not reachable on 127.0.0.1:9200.');
            }
        } catch (Throwable) {
            $this->markTestSkipped('Elasticsearch is not reachable on 127.0.0.1:9200.');
        }

        $this->indices = new IndexManager($client);
        $db            = Database::connect('tests');

        if ($db->tableExists('migrations')) {
            $db->table('migrations')->truncate();
        }

        if ($this->indices->exists(self::INDEX)) {
            $this->indices->delete(self::INDEX);
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->indices) && $this->indices->exists(self::INDEX)) {
            $this->indices->delete(self::INDEX);
        }

        FrameworkServices::resetSingle('migrations');
        Services::resetElasticsearch();
    }

    public function testCodeIgniterMigrateRunsIndexMigration(): void
    {
        $runner = FrameworkServices::migrations(config('Migrations'), Database::connect('tests'), false);
        $runner->setNamespace(APP_NAMESPACE);

        $this->assertTrue($runner->latest());
        $this->assertTrue($this->indices->exists(self::INDEX));
        $this->assertSame(1, $runner->getLastBatch());

        $this->assertTrue($runner->latest());
        $this->assertTrue($runner->regress(0));
        $this->assertFalse($this->indices->exists(self::INDEX));
        $this->assertSame(0, $runner->getLastBatch());
    }
}
