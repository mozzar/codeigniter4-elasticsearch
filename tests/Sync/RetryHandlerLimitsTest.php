<?php

declare(strict_types=1);

namespace Tests\Sync;

use Mozzar\Elasticsearch\Exceptions\SynchronizationException;
use Mozzar\Elasticsearch\Sync\RetryHandler;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class RetryHandlerLimitsTest extends TestCase
{
    public function testMaxAttemptsMustBeAtLeastOne(): void
    {
        $this->expectException(SynchronizationException::class);

        new RetryHandler(0);
    }
}
