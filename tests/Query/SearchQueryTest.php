<?php

declare(strict_types=1);

namespace Tests\Query;

use Mozzar\Elasticsearch\Query\SearchQuery;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class SearchQueryTest extends TestCase
{
    public function testEmptyQueryUsesMatchAll(): void
    {
        $body = (new SearchQuery())->toBody();

        $this->assertEquals(['match_all' => (object) []], $body['query']);
        $this->assertSame(0, $body['from']);
        $this->assertSame(10, $body['size']);
        $this->assertSame(10, (new SearchQuery())->currentSize());
    }

    public function testBoolQueryIncludesMustFilterSortAndAggregations(): void
    {
        $query = (new SearchQuery())
            ->must(['match' => ['title' => 'php']])
            ->filter(['term' => ['status' => 'active']])
            ->sort('price', 'desc')
            ->from(5)
            ->size(2)
            ->aggregations(['avg_price' => ['avg' => ['field' => 'price']]])
            ->source(['title', 'price']);

        $this->assertSame([
            'query' => [
                'bool' => [
                    'must'   => [['match' => ['title' => 'php']]],
                    'filter' => [['term' => ['status' => 'active']]],
                ],
            ],
            'from'    => 5,
            'size'    => 2,
            'sort'    => [['price' => ['order' => 'desc']]],
            'aggs'    => ['avg_price' => ['avg' => ['field' => 'price']]],
            '_source' => ['title', 'price'],
        ], $query->toBody());
    }
}
