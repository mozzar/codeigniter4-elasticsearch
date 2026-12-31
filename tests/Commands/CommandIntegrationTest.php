<?php

declare(strict_types=1);

namespace Tests\Commands;

use CodeIgniter\CLI\CLI;
use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Commands\ClearIndex;
use Mozzar\Elasticsearch\Commands\CreateIndex;
use Mozzar\Elasticsearch\Commands\DeleteIndex;
use Mozzar\Elasticsearch\Commands\SyncStatus;
use Mozzar\Elasticsearch\Index\IndexManager;
use CodeIgniter\Test\Mock\MockInputOutput;
use Config\Services;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
final class CommandIntegrationTest extends TestCase
{
    private IndexManager $indices;

    private string $index;

    protected function setUp(): void
    {
        CLI::setInputOutput(new MockInputOutput());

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

        $this->index   = 'ci4_es_cmd_' . bin2hex(random_bytes(4));
        $this->indices = new IndexManager($client);
    }

    protected function tearDown(): void
    {
        CLI::resetInputOutput();

        if (isset($this->indices) && $this->indices->exists($this->index)) {
            $this->indices->delete($this->index);
        }
    }

    public function testCreateClearDeleteAndStatusCommands(): void
    {
        $this->assertSame(EXIT_SUCCESS, $this->runCommand(CreateIndex::class, [$this->index]));
        $this->assertTrue($this->indices->exists($this->index));

        $this->assertSame(EXIT_SUCCESS, $this->runCommand(ClearIndex::class, [$this->index]));
        $this->assertSame(EXIT_SUCCESS, $this->runCommand(SyncStatus::class, []));
        $this->assertSame(EXIT_SUCCESS, $this->runCommand(DeleteIndex::class, [$this->index]));
        $this->assertFalse($this->indices->exists($this->index));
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
