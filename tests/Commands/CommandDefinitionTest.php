<?php

declare(strict_types=1);

namespace Tests\Commands;

use CodeIgniter\CLI\BaseCommand;
use Mozzar\Elasticsearch\Commands\ClearIndex;
use Mozzar\Elasticsearch\Commands\CreateIndex;
use Mozzar\Elasticsearch\Commands\DeleteIndex;
use Mozzar\Elasticsearch\Commands\MakeMigration;
use Mozzar\Elasticsearch\Commands\Reindex;
use Mozzar\Elasticsearch\Commands\SyncModels;
use Mozzar\Elasticsearch\Commands\SyncStatus;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @internal
 */
final class CommandDefinitionTest extends TestCase
{
    public function testCommandsAreDiscoverableSparkCommands(): void
    {
        $commands = [
            CreateIndex::class => 'elasticsearch:create-index',
            DeleteIndex::class => 'elasticsearch:delete-index',
            ClearIndex::class  => 'elasticsearch:clear-index',
            Reindex::class     => 'elasticsearch:reindex',
            SyncModels::class  => 'elasticsearch:sync-models',
            SyncStatus::class    => 'elasticsearch:sync-status',
            MakeMigration::class => 'elasticsearch:make-migration',
        ];

        foreach ($commands as $class => $name) {
            $reflection = new ReflectionClass($class);

            $this->assertTrue($reflection->isSubclassOf(BaseCommand::class), $class);
            $this->assertTrue($reflection->isInstantiable(), $class);

            $defaults = $reflection->getDefaultProperties();
            $this->assertSame('Elasticsearch', $defaults['group'] ?? null, $class);
            $this->assertSame($name, $defaults['name'] ?? null, $class);
            $this->assertNotSame('', $defaults['description'] ?? '', $class);
        }

        $reindex = (new ReflectionClass(Reindex::class))->getDefaultProperties();
        $sync    = (new ReflectionClass(SyncModels::class))->getDefaultProperties();

        $this->assertArrayHasKey('fresh', $reindex['options'] ?? []);
        $this->assertArrayHasKey('connection', $reindex['options'] ?? []);
        $this->assertArrayHasKey('retry', $sync['options'] ?? []);
        $this->assertArrayHasKey('connection', $sync['options'] ?? []);
    }
}
