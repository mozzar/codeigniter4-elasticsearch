<?php

declare(strict_types=1);

namespace Tests\Support\Performance;

interface CatalogEngine
{
    public function name(): string;

    public function driver(): string;

    public function available(): bool;

    public function unavailableReason(): string;

    public function version(): string;

    public function setup(): void;

    public function teardown(): void;

    /**
     * @param list<array{id: int, title: string, description: string, status: string, price: int, sku: string}> $rows
     */
    public function insertBatch(array $rows): void;

    public function afterLoad(): void;

    public function likeSearch(string $term, int $limit): int;

    public function likeFilteredSearch(string $term, string $status, int $minPrice, int $limit): int;

    public function likeCount(string $term): int;

    public function likeAggregate(string $term): int;

    public function fulltextSearch(string $term, int $limit): ?int;

    public function fulltextFilteredSearch(string $term, string $status, int $minPrice, int $limit): ?int;

    public function fulltextCount(string $term): ?int;

    public function fulltextAggregate(string $term): ?int;

    public function primaryKey(int $id): int;
}
