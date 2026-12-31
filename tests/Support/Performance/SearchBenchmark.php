<?php

declare(strict_types=1);

namespace Tests\Support\Performance;

use Elastic\Elasticsearch\Client;
use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Query\QueryBuilder;
use RuntimeException;
use Throwable;

final class SearchBenchmark
{
    public const INDEX = 'ci4_es_bench_products';

    public function __construct(
        private readonly Client $client,
        private readonly int $limit = 20,
    ) {
    }

    public static function client(): Client
    {
        return (new ClientFactory())->create([
            'hosts'   => ['http://127.0.0.1:9200'],
            'timeout' => 30,
            'retries' => 1,
        ]);
    }

    public static function elasticsearchAvailable(): bool
    {
        try {
            return self::client()->ping()->asBool();
        } catch (Throwable) {
            return false;
        }
    }

    public function prepareIndex(): void
    {
        if ($this->client->indices()->exists(['index' => self::INDEX])->asBool()) {
            $this->client->indices()->delete(['index' => self::INDEX]);
        }

        $this->client->indices()->create([
            'index' => self::INDEX,
            'body'  => [
                'settings' => [
                    'number_of_shards'   => 1,
                    'number_of_replicas' => 0,
                ],
                'mappings' => [
                    'properties' => [
                        'title'       => ['type' => 'text', 'analyzer' => 'english'],
                        'description' => ['type' => 'text', 'analyzer' => 'english'],
                        'status'      => ['type' => 'keyword'],
                        'price'       => ['type' => 'integer'],
                        'sku'         => ['type' => 'keyword'],
                    ],
                ],
            ],
        ]);
    }

    /**
     * @param list<array{id: int, title: string, description: string, status: string, price: int, sku: string}> $rows
     */
    public function indexBatch(array $rows): void
    {
        $body = [];

        foreach ($rows as $row) {
            $body[] = ['index' => ['_index' => self::INDEX, '_id' => (string) $row['id']]];
            $body[] = [
                'title'       => $row['title'],
                'description' => $row['description'],
                'status'      => $row['status'],
                'price'       => $row['price'],
                'sku'         => $row['sku'],
            ];
        }

        if ($body !== []) {
            $this->client->bulk(['body' => $body, 'refresh' => false]);
        }
    }

    public function refreshIndex(): void
    {
        $this->client->indices()->refresh(['index' => self::INDEX]);
    }

    public function dropIndex(): void
    {
        if ($this->client->indices()->exists(['index' => self::INDEX])->asBool()) {
            $this->client->indices()->delete(['index' => self::INDEX]);
        }
    }

    public function elasticsearchSearch(string $term, array $options = []): int
    {
        return count($this->query($term, $options)->limit($this->limit)->hits());
    }

    public function elasticsearchFilteredSearch(string $term, string $status, int $minPrice): int
    {
        return count(
            $this->query($term)
                ->where('status', $status)
                ->filter(static function ($filters) use ($minPrice): void {
                    $filters->range('price', ['gte' => $minPrice]);
                })
                ->limit($this->limit)
                ->hits(),
        );
    }

    public function elasticsearchCount(string $term, array $options = []): int
    {
        return $this->query($term, $options)->count();
    }

    public function elasticsearchAggregate(string $term): int
    {
        $response = $this->query($term)
            ->limit(0)
            ->aggregations(static function ($aggregations): void {
                $aggregations->terms('by_status', 'status')->avg('avg_price', 'price');
            })
            ->get();

        return count($response['aggregations']['by_status']['buckets'] ?? []);
    }

    public function elasticsearchPrimaryKey(int $id): int
    {
        $response = $this->client->get(['index' => self::INDEX, 'id' => (string) $id])->asArray();

        return isset($response['_id']) ? 1 : 0;
    }

    /**
     * @return array<string, mixed>
     */
    public function run(CatalogEngine $engine, int $rows, int $iterations, int $warmup = 5): array
    {
        if (! $engine->available()) {
            throw new RuntimeException($engine->name() . ' is unavailable: ' . $engine->unavailableReason());
        }

        try {
            $engine->setup();
            $this->prepareIndex();

            $dataset = CatalogDataset::rows($rows);

            foreach (array_chunk($dataset, 200) as $batch) {
                $engine->insertBatch($batch);
                $this->indexBatch($batch);
            }

            $engine->afterLoad();
            $this->refreshIndex();

            $term      = CatalogDataset::TERM;
            $stemTerm  = CatalogDataset::STEM_TERM;
            $fuzzyTerm = CatalogDataset::FUZZY_TERM;
            $minPrice  = CatalogDataset::MIN_PRICE;
            $pkId      = (int) max(1, intdiv($rows, 2));
            $fuzzy     = ['fuzziness' => 'AUTO'];
            $cases     = [
                'multi_field' => [
                    'like'          => fn (): int => $engine->likeSearch($term, $this->limit),
                    'fulltext'      => fn (): ?int => $engine->fulltextSearch($term, $this->limit),
                    'elasticsearch' => fn (): int => $this->elasticsearchSearch($term),
                ],
                'analyzed' => [
                    'like'          => fn (): int => $engine->likeSearch($stemTerm, $this->limit),
                    'fulltext'      => fn (): ?int => $engine->fulltextSearch($stemTerm, $this->limit),
                    'elasticsearch' => fn (): int => $this->elasticsearchSearch($stemTerm),
                ],
                'fuzzy' => [
                    'like'          => fn (): int => $engine->likeSearch($fuzzyTerm, $this->limit),
                    'fulltext'      => fn (): ?int => $engine->fulltextSearch($fuzzyTerm, $this->limit),
                    'elasticsearch' => fn (): int => $this->elasticsearchSearch($fuzzyTerm, $fuzzy),
                ],
                'filtered' => [
                    'like'          => fn (): int => $engine->likeFilteredSearch($term, 'active', $minPrice, $this->limit),
                    'fulltext'      => fn (): ?int => $engine->fulltextFilteredSearch($term, 'active', $minPrice, $this->limit),
                    'elasticsearch' => fn (): int => $this->elasticsearchFilteredSearch($term, 'active', $minPrice),
                ],
                'aggregation' => [
                    'like'          => fn (): int => $engine->likeAggregate($term),
                    'fulltext'      => fn (): ?int => $engine->fulltextAggregate($term),
                    'elasticsearch' => fn (): int => $this->elasticsearchAggregate($term),
                ],
                'primary_key' => [
                    'sql'           => fn (): int => $engine->primaryKey($pkId),
                    'elasticsearch' => fn (): int => $this->elasticsearchPrimaryKey($pkId),
                ],
            ];

            $results = [
                'engine'  => $engine->name(),
                'driver'  => $engine->driver(),
                'version' => $engine->version(),
                'rows'    => $rows,
                'cases'   => [],
            ];

            foreach ($cases as $caseName => $queries) {
                $results['cases'][$caseName] = [];

                foreach ($queries as $queryName => $callback) {
                    $hits = $callback();

                    if ($hits === null) {
                        $results['cases'][$caseName][$queryName] = null;
                        continue;
                    }

                    $results['cases'][$caseName][$queryName] = $this->measure($callback, $iterations, $warmup, (int) $hits);
                }
            }

            return $results;
        } finally {
            $engine->teardown();
            $this->dropIndex();
        }
    }

    /**
     * @param callable(): (int|null) $callback
     *
     * @return array{hits: int, median_ms: float, p95_ms: float, qps: float}
     */
    public function measure(callable $callback, int $iterations, int $warmup, int $hits): array
    {
        for ($i = 0; $i < $warmup; $i++) {
            $callback();
        }

        $samples  = [];
        $startAll = hrtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $start = hrtime(true);
            $callback();
            $samples[] = (hrtime(true) - $start) / 1e6;
        }

        $elapsedMs = (hrtime(true) - $startAll) / 1e6;
        sort($samples);

        return [
            'hits'      => $hits,
            'median_ms' => round($samples[(int) floor((count($samples) - 1) * 0.50)], 3),
            'p95_ms'    => round($samples[(int) floor((count($samples) - 1) * 0.95)], 3),
            'qps'       => round($iterations / max($elapsedMs / 1000, 0.000001), 1),
        ];
    }

    /**
     * @param array<string, mixed> $options
     */
    private function query(string $term, array $options = []): QueryBuilder
    {
        return (new QueryBuilder($this->client, self::INDEX))
            ->multiMatch($term, ['title', 'description'], $options);
    }
}
