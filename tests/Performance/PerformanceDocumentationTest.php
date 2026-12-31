<?php

declare(strict_types=1);

namespace Tests\Performance;

use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class PerformanceDocumentationTest extends TestCase
{
    public function testPerformanceDocumentDescribesEveryCodeIgniterDatabase(): void
    {
        $path = ROOTPATH . 'PERFORMANCE.md';

        $this->assertFileExists($path);

        $contents = (string) file_get_contents($path);

        foreach (['MySQL', 'MariaDB', 'PostgreSQL', 'SQLite', 'SQL Server', 'Oracle'] as $engine) {
            $this->assertStringContainsString($engine, $contents);
        }

        $this->assertStringContainsString('LIKE', $contents);
        $this->assertStringContainsString('Elasticsearch', $contents);
        $this->assertStringContainsString('phpunit.benchmark.xml.dist', $contents);
        $this->assertStringContainsString('scripts/benchmark-search.php', $contents);
        $this->assertStringContainsString('50,000', $contents);
        $this->assertStringContainsString('100,000', $contents);
        $this->assertStringContainsString('median', $contents);
        $this->assertStringContainsString('multi-field', $contents);
        $this->assertStringContainsString('keyboards', $contents);
        $this->assertStringContainsString('wirelss', $contents);
        $this->assertStringContainsString('aggregation', $contents);
        $this->assertStringContainsString('Elasticsearch wins', $contents);
        $this->assertStringContainsString('returned 0 hits', $contents);
        $this->assertStringContainsString('| LIKE / ILIKE | Elasticsearch |', $contents);
        $this->assertStringNotContainsString('stays faster than Elasticsearch', $contents);
        $this->assertStringNotContainsString('Primary key', $contents);
        $this->assertStringNotContainsString('pdo_oci', $contents);
        $this->assertStringNotContainsString('was not reachable', $contents);
        $this->assertStringNotContainsString('## SQL Server and Oracle', $contents);
    }
}
