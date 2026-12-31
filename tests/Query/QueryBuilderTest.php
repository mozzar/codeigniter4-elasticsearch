<?php

declare(strict_types=1);

namespace Tests\Query;

use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Query\QueryBuilder;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class QueryBuilderTest extends TestCase
{
    public function testFluentApiBuildsSearchBody(): void
    {
        $client  = (new ClientFactory())->create(['hosts' => ['http://127.0.0.1:9200']]);
        $builder = (new QueryBuilder($client, 'products'))
            ->match('title', 'elastic')
            ->where('status', 'active')
            ->filter(static function ($filters): void {
                $filters->range('price', ['gte' => 10]);
            })
            ->aggregations(static function ($aggs): void {
                $aggs->terms('by_status', 'status');
            })
            ->multiMatch('elastic', ['title', 'sku'])
            ->mustNot('status', 'archived')
            ->should('title', 'guide')
            ->orderBy('price', 'desc')
            ->limit(3)
            ->offset(1)
            ->source(['title', 'price']);

        $this->assertSame([
            'query' => [
                'bool' => [
                    'must'     => [
                        ['match' => ['title' => 'elastic']],
                        ['multi_match' => ['query' => 'elastic', 'fields' => ['title', 'sku']]],
                    ],
                    'filter'   => [
                        ['term' => ['status' => 'active']],
                        ['range' => ['price' => ['gte' => 10]]],
                    ],
                    'should'   => [['match' => ['title' => 'guide']]],
                    'must_not' => [['term' => ['status' => 'archived']]],
                ],
            ],
            'from' => 1,
            'size' => 3,
            'sort' => [['price' => ['order' => 'desc']]],
            'aggs' => [
                'by_status' => [
                    'terms' => [
                        'field' => 'status',
                        'size'  => 10,
                    ],
                ],
            ],
            '_source' => ['title', 'price'],
        ], $builder->toSearchQuery()->toBody());
    }
}
