<?php

declare(strict_types=1);

namespace Tests\Benchmark;

use PHPUnit\Framework\TestCase;
use Tests\Support\Performance\CatalogDataset;
use Tests\Support\Performance\EngineFactory;
use Tests\Support\Performance\SearchBenchmark;

/**
 * @internal
 */
final class SearchBenchmarkTest extends TestCase
{
    public function testSearchLatencyAgainstAvailableDatabases(): void
    {
        if (! SearchBenchmark::elasticsearchAvailable()) {
            $this->markTestSkipped('Elasticsearch is not reachable on 127.0.0.1:9200.');
        }

        $rows       = max(100, (int) ($_ENV['BENCHMARK_ROWS'] ?? getenv('BENCHMARK_ROWS') ?: 50000));
        $iterations = max(5, (int) ($_ENV['BENCHMARK_ITERATIONS'] ?? getenv('BENCHMARK_ITERATIONS') ?: 80));
        $benchmark  = new SearchBenchmark(SearchBenchmark::client());
        $payload    = [
            'meta' => [
                'rows'       => $rows,
                'iterations' => $iterations,
                'php'        => PHP_VERSION,
            ],
            'engines' => [],
            'skipped' => [],
        ];

        foreach (EngineFactory::all() as $engine) {
            if (! $engine->available()) {
                $payload['skipped'][$engine->name()] = $engine->unavailableReason();
                $this->assertNotSame('', $engine->unavailableReason());
                continue;
            }

            $result = $benchmark->run($engine, $rows, $iterations);
            $payload['engines'][$engine->name()] = $result;

            $this->assertSame($engine->name(), $result['engine']);
            $this->assertSame($rows, $result['rows']);
            $this->assertSame(min(20, CatalogDataset::expectedMatches($rows)), $result['cases']['multi_field']['like']['hits']);
            $this->assertSame(min(20, CatalogDataset::expectedMatches($rows)), $result['cases']['multi_field']['elasticsearch']['hits']);
            $this->assertLessThan(
                $result['cases']['multi_field']['like']['median_ms'],
                $result['cases']['multi_field']['elasticsearch']['median_ms'],
            );
            $this->assertSame(0, $result['cases']['analyzed']['like']['hits']);
            $this->assertGreaterThan(0, $result['cases']['analyzed']['elasticsearch']['hits']);
            $this->assertSame(0, $result['cases']['fuzzy']['like']['hits']);
            $this->assertGreaterThan(0, $result['cases']['fuzzy']['elasticsearch']['hits']);
            $this->assertSame(min(20, CatalogDataset::expectedFilteredMatches($rows)), $result['cases']['filtered']['like']['hits']);
            $this->assertSame(min(20, CatalogDataset::expectedFilteredMatches($rows)), $result['cases']['filtered']['elasticsearch']['hits']);
            $this->assertLessThan(
                $result['cases']['filtered']['like']['median_ms'],
                $result['cases']['filtered']['elasticsearch']['median_ms'],
            );
            $this->assertGreaterThan(0, $result['cases']['aggregation']['like']['hits']);
            $this->assertGreaterThan(0, $result['cases']['aggregation']['elasticsearch']['hits']);
            $this->assertLessThan(
                $result['cases']['aggregation']['like']['median_ms'],
                $result['cases']['aggregation']['elasticsearch']['median_ms'],
            );
            $this->assertArrayHasKey('median_ms', $result['cases']['multi_field']['elasticsearch']);
            $this->assertGreaterThan(0, $result['cases']['multi_field']['like']['median_ms']);
            $this->assertGreaterThan(0, $result['cases']['multi_field']['elasticsearch']['median_ms']);

            $fuzzyFulltext = $result['cases']['fuzzy']['fulltext'];

            if (is_array($fuzzyFulltext)) {
                $this->assertSame(0, $fuzzyFulltext['hits']);
            }

            if (in_array($engine->name(), ['mysql', 'mariadb'], true)) {
                $analyzedFulltext = $result['cases']['analyzed']['fulltext'];
                $this->assertIsArray($analyzedFulltext);
                $this->assertSame(0, $analyzedFulltext['hits']);
                $this->assertLessThan(
                    $result['cases']['aggregation']['fulltext']['median_ms'],
                    $result['cases']['aggregation']['elasticsearch']['median_ms'],
                );
            }
        }

        $this->assertNotSame([], $payload['engines'], 'At least one catalog database must be available.');

        $target = ROOTPATH . 'build/benchmark-results.json';

        if (! is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }

        file_put_contents($target, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
        $this->assertFileExists($target);
    }
}
