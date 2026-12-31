<?php

declare(strict_types=1);

namespace Tests\Index;

use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Exceptions\IndexNotFoundException;
use Mozzar\Elasticsearch\Index\IndexDefinition;
use Mozzar\Elasticsearch\Index\IndexManager;
use Mozzar\Elasticsearch\Index\IndexMapping;
use Mozzar\Elasticsearch\Index\IndexTemplateManager;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
final class IndexManagerIntegrationTest extends TestCase
{
    private IndexManager $indices;

    private IndexTemplateManager $templates;

    private string $index;

    private string $template;

    protected function setUp(): void
    {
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

        $suffix          = bin2hex(random_bytes(4));
        $this->index     = 'ci4_es_test_' . $suffix;
        $this->template  = 'ci4_es_tpl_' . $suffix;
        $this->indices   = new IndexManager($client);
        $this->templates = new IndexTemplateManager($client);
    }

    protected function tearDown(): void
    {
        if (isset($this->indices) && $this->indices->exists($this->index)) {
            $this->indices->delete($this->index);
        }

        if (isset($this->templates) && $this->templates->exists($this->template)) {
            $this->templates->delete($this->template);
        }
    }

    public function testCreateExistsMappingRefreshClearAndDelete(): void
    {
        $definition = (new IndexDefinition($this->index))
            ->settings(['number_of_shards' => 1, 'number_of_replicas' => 0])
            ->mapping((new IndexMapping())->add('title', ['type' => 'text']));

        $created = $this->indices->create($definition);
        $this->assertTrue($created['acknowledged'] ?? false);
        $this->assertTrue($this->indices->exists($this->index));

        $mapping = $this->indices->getMapping($this->index);
        $this->assertSame('text', $mapping[$this->index]['mappings']['properties']['title']['type'] ?? null);

        $this->indices->putMapping($this->index, (new IndexMapping())->add('sku', ['type' => 'keyword']));
        $mapping = $this->indices->getMapping($this->index);
        $this->assertSame('keyword', $mapping[$this->index]['mappings']['properties']['sku']['type'] ?? null);

        $client = (new ClientFactory())->create(['hosts' => ['http://127.0.0.1:9200']]);
        $client->index([
            'index' => $this->index,
            'id'    => '1',
            'body'  => ['title' => 'Demo', 'sku' => 'A-1'],
        ]);
        $this->indices->refresh($this->index);

        $cleared = $this->indices->clear($this->index);
        $this->assertSame(1, $cleared['deleted'] ?? 0);

        $deleted = $this->indices->delete($this->index);
        $this->assertTrue($deleted['acknowledged'] ?? false);
        $this->assertFalse($this->indices->exists($this->index));
    }

    public function testMissingIndexThrows(): void
    {
        $this->expectException(IndexNotFoundException::class);

        $this->indices->get('ci4_es_missing_' . bin2hex(random_bytes(3)));
    }

    public function testIndexTemplateLifecycle(): void
    {
        $this->templates->put($this->template, [
            'index_patterns' => [$this->index . '-*'],
            'template'       => [
                'settings' => [
                    'number_of_shards'   => 1,
                    'number_of_replicas' => 0,
                ],
            ],
        ]);

        $this->assertTrue($this->templates->exists($this->template));
        $template = $this->templates->get($this->template);
        $this->assertNotEmpty($template['index_templates'] ?? []);

        $this->templates->delete($this->template);
        $this->assertFalse($this->templates->exists($this->template));
    }

    public function testRecreatePreservesMappingSettingsAndAliases(): void
    {
        $this->indices->create(
            (new IndexDefinition($this->index))
                ->settings(['number_of_shards' => 1, 'number_of_replicas' => 0])
                ->mapping((new IndexMapping())->add('title', ['type' => 'text']))
                ->aliases(['ci4_es_alias_' . $this->index => []]),
        );

        $recreated = $this->indices->recreate($this->index);
        $this->assertTrue($recreated['acknowledged'] ?? false);

        $mapping = $this->indices->getMapping($this->index);
        $this->assertSame('text', $mapping[$this->index]['mappings']['properties']['title']['type'] ?? null);

        $definition = $this->indices->definition($this->index);
        $this->assertSame(1, (int) ($definition->toBody()['settings']['number_of_shards'] ?? 0));
        $this->assertArrayHasKey('ci4_es_alias_' . $this->index, $definition->toBody()['aliases'] ?? []);
    }

    public function testMissingTemplateThrowsTemplateMessage(): void
    {
        $this->expectException(IndexNotFoundException::class);
        $this->expectExceptionMessage('index template');

        $this->templates->get('ci4_es_missing_tpl_' . bin2hex(random_bytes(3)));
    }
}
