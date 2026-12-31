<?php

declare(strict_types=1);

namespace Tests\Query;

use Mozzar\Elasticsearch\Bulk\BulkManager;
use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Index\IndexDefinition;
use Mozzar\Elasticsearch\Index\IndexManager;
use Mozzar\Elasticsearch\Index\IndexMapping;
use Mozzar\Elasticsearch\Query\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
final class QueryBulkIntegrationTest extends TestCase
{
    private IndexManager $indices;

    private string $index;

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

        $this->index   = 'ci4_es_query_' . bin2hex(random_bytes(4));
        $this->indices = new IndexManager($client);
        $this->indices->create(
            (new IndexDefinition($this->index))
                ->settings(['number_of_shards' => 1, 'number_of_replicas' => 0])
                ->mapping(
                    (new IndexMapping())
                        ->add('title', ['type' => 'text'])
                        ->add('status', ['type' => 'keyword'])
                        ->add('price', ['type' => 'integer']),
                ),
        );
    }

    protected function tearDown(): void
    {
        if (isset($this->indices) && $this->indices->exists($this->index)) {
            $this->indices->delete($this->index);
        }
    }

    public function testBulkIndexThenQueryFilterAndCount(): void
    {
        $client = (new ClientFactory())->create([
            'hosts'   => ['http://127.0.0.1:9200'],
            'retries' => 1,
            'timeout' => 30,
        ]);

        $bulk = (new BulkManager($client, $this->index, 500))->refresh();
        $bulk->index(['title' => 'Elasticsearch guide', 'status' => 'active', 'price' => 15], '1')
            ->index(['title' => 'CodeIgniter notes', 'status' => 'draft', 'price' => 8], '2')
            ->index(['title' => 'Elasticsearch queries', 'status' => 'active', 'price' => 22], '3')
            ->flush();

        $query = new QueryBuilder($client, $this->index);
        $hits  = $query->match('title', 'Elasticsearch')
            ->where('status', 'active')
            ->orderBy('price', 'asc')
            ->limit(10)
            ->hits();

        $this->assertCount(2, $hits);
        $this->assertSame('1', $hits[0]['_id']);
        $this->assertSame(2, (new QueryBuilder($client, $this->index))->where('status', 'active')->count());
        $this->assertSame('Elasticsearch guide', (new QueryBuilder($client, $this->index))->where('status', 'active')->orderBy('price', 'asc')->first()['title'] ?? null);

        $sized = (new QueryBuilder($client, $this->index))->where('status', 'active')->limit(10);
        $this->assertSame('Elasticsearch guide', $sized->orderBy('price', 'asc')->first()['title'] ?? null);
        $this->assertSame(10, $sized->toSearchQuery()->currentSize());

        $shouldHits = (new QueryBuilder($client, $this->index))->should('title', 'Elasticsearch')->hits();
        $this->assertNotSame([], $shouldHits);

        $immediate = (new BulkManager($client, $this->index, 500, false))->refresh();
        $immediate->index(['title' => 'Immediate bulk', 'status' => 'active', 'price' => 5], '4');
        $this->assertSame(0, $immediate->pending());
    }
}
