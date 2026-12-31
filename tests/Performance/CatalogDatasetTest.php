<?php

declare(strict_types=1);

namespace Tests\Performance;

use PHPUnit\Framework\TestCase;
use Tests\Support\Performance\CatalogDataset;
use Tests\Support\Performance\EngineFactory;

/**
 * @internal
 */
final class CatalogDatasetTest extends TestCase
{
    public function testMatchingTitlesStayInTheTailOfTheCatalog(): void
    {
        $rows = 400;

        $this->assertGreaterThan(0, CatalogDataset::expectedMatches($rows));
        $this->assertGreaterThan(0, CatalogDataset::expectedStemMatches($rows));
        $this->assertGreaterThan(0, CatalogDataset::expectedFilteredMatches($rows));
        $this->assertFalse(CatalogDataset::hasTerm(1, $rows));
        $this->assertTrue(CatalogDataset::hasTerm($rows - 7, $rows));
        $this->assertTrue(CatalogDataset::hasWirelessDescription($rows - 5, $rows));
        $this->assertTrue(CatalogDataset::hasKeyboardTitle($rows - 3, $rows));
        $this->assertSame('%wireless%', CatalogDataset::likePattern());
        $this->assertSame('%keyboards%', CatalogDataset::likePattern(CatalogDataset::STEM_TERM));
        $this->assertCount($rows, CatalogDataset::rows($rows));
        $this->assertStringNotContainsString('keyboards', CatalogDataset::row($rows - 7, $rows)['title']);
        $this->assertStringContainsString('wireless', CatalogDataset::row($rows - 5, $rows)['description']);
    }

    public function testFactoryCoversEveryCodeIgniterDatabaseDriver(): void
    {
        $drivers = [];

        foreach (EngineFactory::all() as $engine) {
            $drivers[] = $engine->driver();
        }

        foreach (EngineFactory::ci4Drivers() as $driver) {
            $this->assertContains($driver, $drivers);
        }

        $names = [];

        foreach (EngineFactory::all() as $engine) {
            $names[] = $engine->name();
        }

        foreach (['mysql', 'mariadb', 'postgresql', 'sqlite', 'sqlsrv', 'oci8'] as $name) {
            $this->assertContains($name, $names);
        }
    }
}
