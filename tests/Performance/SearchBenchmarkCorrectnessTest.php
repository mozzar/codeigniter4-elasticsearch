<?php

declare(strict_types=1);

namespace Tests\Performance;

use PHPUnit\Framework\TestCase;
use Tests\Support\Performance\CatalogDataset;
use Tests\Support\Performance\CatalogEngine;
use Tests\Support\Performance\EngineFactory;
use Tests\Support\Performance\SearchBenchmark;

/**
 * @internal
 */
final class SearchBenchmarkCorrectnessTest extends TestCase
{
    private const ROWS = 400;

    public function testAvailableDatabasesReturnTheSameSearchCountsAsElasticsearch(): void
    {
        if (! SearchBenchmark::elasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch is not reachable on 127.0.0.1:9200.');
        }

        $available = 0;

        foreach (EngineFactory::all('ci4_es_phpunit') as $engine) {
            if (! $engine->available()) {
                continue;
            }

            $available++;
            $this->assertEngineMatchesElasticsearch($engine);
        }

        $this->assertGreaterThan(0, $available, 'At least one catalog database must be available.');
    }

    public function testUnavailableDriversAreReportedWithoutAbortingTheSuite(): void
    {
        foreach (EngineFactory::all('ci4_es_phpunit') as $engine) {
            if ($engine->available()) {
                $this->assertSame('', $engine->unavailableReason());
                continue;
            }

            $this->assertNotSame('', $engine->unavailableReason());
        }

        $this->assertTrue(true);
    }

    private function assertEngineMatchesElasticsearch(CatalogEngine $engine): void
    {
        $benchmark = new SearchBenchmark(SearchBenchmark::client());

        try {
            $engine->setup();
            $benchmark->prepareIndex();

            foreach (array_chunk(CatalogDataset::rows(self::ROWS), 200) as $batch) {
                $engine->insertBatch($batch);
                $benchmark->indexBatch($batch);
            }

            $engine->afterLoad();
            $benchmark->refreshIndex();

            $expected  = CatalogDataset::expectedMatches(self::ROWS);
            $filtered  = CatalogDataset::expectedFilteredMatches(self::ROWS);
            $term      = CatalogDataset::TERM;
            $page      = min(20, $expected);
            $filterPage = min(20, $filtered);

            $this->assertSame($expected, $engine->likeCount($term), $engine->name() . ' LIKE count');
            $this->assertSame($expected, $benchmark->elasticsearchCount($term), 'Elasticsearch count');
            $this->assertSame($page, $engine->likeSearch($term, 20), $engine->name() . ' LIKE search');
            $this->assertSame($page, $benchmark->elasticsearchSearch($term), 'Elasticsearch search');
            $this->assertSame(0, $engine->likeCount(CatalogDataset::STEM_TERM), $engine->name() . ' LIKE stem count');
            $this->assertGreaterThan(0, $benchmark->elasticsearchCount(CatalogDataset::STEM_TERM), 'Elasticsearch stem count');
            $this->assertSame(0, $engine->likeCount(CatalogDataset::FUZZY_TERM), $engine->name() . ' LIKE fuzzy count');
            $this->assertGreaterThan(0, $benchmark->elasticsearchCount(CatalogDataset::FUZZY_TERM, ['fuzziness' => 'AUTO']), 'Elasticsearch fuzzy count');

            $fuzzyFulltextHits = $engine->fulltextSearch(CatalogDataset::FUZZY_TERM, 20);

            if ($fuzzyFulltextHits !== null) {
                $this->assertSame(0, $fuzzyFulltextHits, $engine->name() . ' fulltext fuzzy hits');
            }

            if (in_array($engine->name(), ['mysql', 'mariadb'], true)) {
                $stemFulltextHits = $engine->fulltextSearch(CatalogDataset::STEM_TERM, 20);
                $this->assertSame(0, $stemFulltextHits, $engine->name() . ' fulltext stem hits');
            }
            $this->assertSame(
                $filterPage,
                $engine->likeFilteredSearch($term, 'active', CatalogDataset::MIN_PRICE, 20),
                $engine->name() . ' filtered LIKE',
            );
            $this->assertSame(
                $filterPage,
                $benchmark->elasticsearchFilteredSearch($term, 'active', CatalogDataset::MIN_PRICE),
                'Elasticsearch filtered search',
            );
            $this->assertGreaterThan(0, $engine->likeAggregate($term), $engine->name() . ' LIKE aggregation');
            $this->assertGreaterThan(0, $benchmark->elasticsearchAggregate($term), 'Elasticsearch aggregation');
            $this->assertSame(1, $engine->primaryKey(200), $engine->name() . ' primary key');
            $this->assertSame(1, $benchmark->elasticsearchPrimaryKey(200), 'Elasticsearch primary key');

            $fulltextCount = $engine->fulltextCount($term);

            if ($fulltextCount !== null) {
                $this->assertSame($expected, $fulltextCount, $engine->name() . ' fulltext count');
            }

            $measured = $benchmark->measure(static fn (): int => 1, 5, 1, 1);
            $this->assertSame(1, $measured['hits']);
            $this->assertArrayHasKey('median_ms', $measured);
            $this->assertArrayHasKey('p95_ms', $measured);
            $this->assertArrayHasKey('qps', $measured);
        } finally {
            $engine->teardown();
            $benchmark->dropIndex();
        }
    }
}
