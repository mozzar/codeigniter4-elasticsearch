<?php

declare(strict_types=1);

namespace Tests\Query;

use Mozzar\Elasticsearch\Query\FilterBuilder;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class FilterBuilderTest extends TestCase
{
    public function testBuildsTermTermsRangeAndExistsFilters(): void
    {
        $filters = (new FilterBuilder())
            ->term('status', 'active')
            ->terms('tags', ['php', 'ci4'])
            ->range('price', ['gte' => 10, 'lte' => 20])
            ->exists('sku')
            ->toArray();

        $this->assertSame([
            ['term' => ['status' => 'active']],
            ['terms' => ['tags' => ['php', 'ci4']]],
            ['range' => ['price' => ['gte' => 10, 'lte' => 20]]],
            ['exists' => ['field' => 'sku']],
        ], $filters);
    }
}
