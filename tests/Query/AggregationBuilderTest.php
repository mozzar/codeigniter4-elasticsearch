<?php

declare(strict_types=1);

namespace Tests\Query;

use Mozzar\Elasticsearch\Query\AggregationBuilder;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class AggregationBuilderTest extends TestCase
{
    public function testBuildsTermsAndMetricAggregations(): void
    {
        $aggs = (new AggregationBuilder())
            ->terms('by_status', 'status', 5)
            ->avg('avg_price', 'price')
            ->sum('sum_price', 'price')
            ->min('min_price', 'price')
            ->max('max_price', 'price')
            ->cardinality('unique_status', 'status')
            ->toArray();

        $this->assertSame([
            'by_status' => [
                'terms' => [
                    'field' => 'status',
                    'size'  => 5,
                ],
            ],
            'avg_price' => ['avg' => ['field' => 'price']],
            'sum_price' => ['sum' => ['field' => 'price']],
            'min_price' => ['min' => ['field' => 'price']],
            'max_price' => ['max' => ['field' => 'price']],
            'unique_status' => ['cardinality' => ['field' => 'status']],
        ], $aggs);
    }
}
