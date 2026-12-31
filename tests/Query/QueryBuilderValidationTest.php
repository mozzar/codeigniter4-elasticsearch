<?php

declare(strict_types=1);

namespace Tests\Query;

use Mozzar\Elasticsearch\Client\ClientFactory;
use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;
use Mozzar\Elasticsearch\Query\AggregationBuilder;
use Mozzar\Elasticsearch\Query\FilterBuilder;
use Mozzar\Elasticsearch\Query\QueryBuilder;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class QueryBuilderValidationTest extends TestCase
{
    public function testEmptyIndexNameIsRejected(): void
    {
        $this->expectException(ElasticsearchException::class);
        $this->expectExceptionMessage('Index name cannot be empty');

        $this->builder()->index('  ');
    }

    public function testMultiMatchRequiresFields(): void
    {
        $this->expectException(ElasticsearchException::class);
        $this->expectExceptionMessage('at least one field');

        $this->builder()->multiMatch('php', []);
    }

    public function testMultiMatchAcceptsFuzzinessAndOperator(): void
    {
        $body = $this->builder()
            ->multiMatch('wirelss', ['title', 'description'], ['fuzziness' => 'AUTO', 'operator' => 'and'])
            ->toSearchQuery()
            ->toBody();

        $this->assertSame(
            [
                'query'  => 'wirelss',
                'fields' => ['title', 'description'],
                'fuzziness' => 'AUTO',
                'operator'  => 'and',
            ],
            $body['query']['bool']['must'][0]['multi_match'],
        );
    }

    public function testFilterAndAggregationObjectsAreAccepted(): void
    {
        $body = $this->builder()
            ->filter((new FilterBuilder())->term('status', 'active'))
            ->aggregations((new AggregationBuilder())->avg('avg_price', 'price'))
            ->sort('price')
            ->toSearchQuery()
            ->toBody();

        $this->assertSame([['term' => ['status' => 'active']]], $body['query']['bool']['filter']);
        $this->assertSame(['avg' => ['field' => 'price']], $body['aggs']['avg_price']);
        $this->assertSame([['price' => ['order' => 'asc']]], $body['sort']);
    }

    private function builder(): QueryBuilder
    {
        return new QueryBuilder(
            (new ClientFactory())->create(['hosts' => ['http://127.0.0.1:9200']]),
            'products',
        );
    }
}
