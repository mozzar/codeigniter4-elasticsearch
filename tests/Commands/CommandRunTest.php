<?php

declare(strict_types=1);

namespace Tests\Commands;

use CodeIgniter\CLI\CLI;
use Mozzar\Elasticsearch\Commands\ClearIndex;
use Mozzar\Elasticsearch\Commands\CreateIndex;
use Mozzar\Elasticsearch\Commands\DeleteIndex;
use Mozzar\Elasticsearch\Commands\MakeMigration;
use Mozzar\Elasticsearch\Commands\Reindex;
use CodeIgniter\Test\Mock\MockInputOutput;
use Config\Services;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class CommandRunTest extends TestCase
{
    protected function setUp(): void
    {
        CLI::setInputOutput(new MockInputOutput());
    }

    protected function tearDown(): void
    {
        CLI::resetInputOutput();

        foreach (glob(APPPATH . 'Database/Migrations/*_CreatePhpunitProbeIndex.php') ?: [] as $file) {
            unlink($file);
        }
    }

    public function testIndexCommandsRequireAnIndexName(): void
    {
        foreach ([CreateIndex::class, DeleteIndex::class, ClearIndex::class] as $class) {
            $this->assertSame(EXIT_ERROR, $this->runCommand($class, []));
        }
    }

    public function testReindexRequiresAModelClass(): void
    {
        $this->assertSame(EXIT_ERROR, $this->runCommand(Reindex::class, []));
    }

    public function testMakeMigrationRejectsAnEmptyName(): void
    {
        $this->assertSame(EXIT_ERROR, $this->runCommand(MakeMigration::class, []));
        $this->assertSame(EXIT_ERROR, $this->runCommand(MakeMigration::class, ['123Bad']));
    }

    public function testMakeMigrationWritesACodeIgniterMigration(): void
    {
        $name = 'CreatePhpunitProbeIndex';
        $code = $this->runCommand(MakeMigration::class, [$name]);

        $this->assertSame(EXIT_SUCCESS, $code);

        $files = glob(APPPATH . 'Database/Migrations/*_' . $name . '.php') ?: [];
        $this->assertCount(1, $files);

        $contents = (string) file_get_contents($files[0]);
        $this->assertStringContainsString('use Mozzar\\Elasticsearch\\Database\\ElasticsearchTrait;', $contents);
        $this->assertStringContainsString('addElasticIndex', $contents);
        $this->assertStringContainsString('dropElasticIndex', $contents);

        unlink($files[0]);
    }

    /**
     * @param class-string $class
     * @param list<string> $params
     */
    private function runCommand(string $class, array $params): int
    {
        $command = new $class(Services::logger(), Services::commands());

        $result = $command->run($params);

        return is_int($result) ? $result : EXIT_SUCCESS;
    }
}
