<?php

declare(strict_types=1);

namespace Tests\Query;

use Mozzar\Elasticsearch\Exceptions\ElasticsearchException;
use Mozzar\Elasticsearch\Query\SearchQuery;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class SearchQueryValidationTest extends TestCase
{
    public function testShouldClauseIsIncludedInBoolQuery(): void
    {
        $body = (new SearchQuery())
            ->should(['match' => ['title' => 'php']])
            ->toBody();

        $this->assertSame([['match' => ['title' => 'php']]], $body['query']['bool']['should']);
    }

    public function testCountBodyContainsOnlyTheQuery(): void
    {
        $query = (new SearchQuery())->must(['match' => ['title' => 'php']]);

        $this->assertSame([
            'query' => [
                'bool' => [
                    'must' => [['match' => ['title' => 'php']]],
                ],
            ],
        ], $query->toCountBody());
    }

    public function testEmptyClauseIsRejected(): void
    {
        $this->expectException(ElasticsearchException::class);
        $this->expectExceptionMessage('cannot be empty');

        (new SearchQuery())->must([]);
    }

    public function testInvalidSortDirectionIsRejected(): void
    {
        $this->expectException(ElasticsearchException::class);
        $this->expectExceptionMessage('asc or desc');

        (new SearchQuery())->sort('price', 'up');
    }

    public function testNegativeSizeIsRejected(): void
    {
        $this->expectException(ElasticsearchException::class);

        (new SearchQuery())->size(-1);
    }
}
