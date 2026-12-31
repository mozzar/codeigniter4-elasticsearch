<?php

declare(strict_types=1);

namespace Tests\Query;

use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;
use Mozzar\Elasticsearch\Query\AggregationBuilder;
use Mozzar\Elasticsearch\Query\FilterBuilder;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class FilterAndAggregationValidationTest extends TestCase
{
    public function testEmptyFilterFieldIsRejected(): void
    {
        $this->expectException(ElasticsearchException::class);

        (new FilterBuilder())->term('  ', 'active');
    }

    public function testEmptyRangeIsRejected(): void
    {
        $this->expectException(ElasticsearchException::class);

        (new FilterBuilder())->range('price', []);
    }

    public function testRawFilterIsKept(): void
    {
        $filters = (new FilterBuilder())
            ->raw(['exists' => ['field' => 'sku']])
            ->toArray();

        $this->assertSame([['exists' => ['field' => 'sku']]], $filters);
    }

    public function testInvalidAggregationSizeIsRejected(): void
    {
        $this->expectException(ElasticsearchException::class);

        (new AggregationBuilder())->terms('by_status', 'status', 0);
    }

    public function testRawAggregationIsKept(): void
    {
        $aggs = (new AggregationBuilder())
            ->raw('price_stats', ['stats' => ['field' => 'price']])
            ->toArray();

        $this->assertSame(['stats' => ['field' => 'price']], $aggs['price_stats']);
    }
}
