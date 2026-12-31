<?php

declare(strict_types=1);

namespace Tests\Support\Performance;

use PDO;

class PostgresCatalogEngine extends AbstractPdoCatalogEngine
{
    public function __construct(
        private readonly string $host = '127.0.0.1',
        private readonly int $port = 5432,
        private readonly string $user = 'postgres',
        private readonly string $password = 'postgres',
        private readonly string $database = 'ci4_es_bench',
    ) {
    }

    public function name(): string
    {
        return 'postgresql';
    }

    public function driver(): string
    {
        return 'Postgre';
    }

    public function setup(): void
    {
        $this->connect(false);
        $this->pdo()->exec("SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = " . $this->pdo()->quote($this->database) . ' AND pid <> pg_backend_pid()');
        $this->pdo()->exec('DROP DATABASE IF EXISTS ' . $this->database);
        $this->pdo()->exec('CREATE DATABASE ' . $this->database);
        $this->disconnect();
        $this->connect(true);
        $this->pdo()->exec(
            'CREATE TABLE products (
                id INT NOT NULL PRIMARY KEY,
                title VARCHAR(191) NOT NULL,
                description TEXT NOT NULL,
                status VARCHAR(32) NOT NULL,
                price INT NOT NULL,
                sku VARCHAR(64) NOT NULL
            )',
        );
    }

    public function teardown(): void
    {
        try {
            $this->connect(false);
            $this->pdo()->exec("SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = " . $this->pdo()->quote($this->database) . ' AND pid <> pg_backend_pid()');
            $this->pdo()->exec('DROP DATABASE IF EXISTS ' . $this->database);
        } catch (\Throwable) {
        }

        $this->disconnect();
    }

    public function afterLoad(): void
    {
        $this->pdo()->exec('CREATE INDEX products_status_idx ON products (status)');
        $this->pdo()->exec('CREATE INDEX products_price_idx ON products (price)');
        $this->pdo()->exec("CREATE INDEX products_fts_idx ON products USING GIN (to_tsvector('english', coalesce(title, '') || ' ' || coalesce(description, '')))");
    }

    protected function connect(bool $withDatabase): void
    {
        $database = $withDatabase ? $this->database : 'postgres';
        $this->pdo = new PDO(
            sprintf('pgsql:host=%s;port=%d;dbname=%s', $this->host, $this->port, $database),
            $this->user,
            $this->password,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT            => 3,
            ],
        );
    }

    protected function versionSql(): string
    {
        return 'SELECT version()';
    }

    protected function likeSearchSql(int $limit): string
    {
        return 'SELECT id, title, status, price FROM products WHERE title ILIKE ? OR description ILIKE ? ORDER BY id ASC LIMIT ' . $limit;
    }

    protected function likeFilteredSearchSql(int $limit): string
    {
        return 'SELECT id, title, status, price FROM products WHERE status = ? AND price >= ? AND (title ILIKE ? OR description ILIKE ?) ORDER BY id ASC LIMIT ' . $limit;
    }

    protected function likeCountSql(): string
    {
        return 'SELECT COUNT(*) FROM products WHERE title ILIKE ? OR description ILIKE ?';
    }

    protected function likeAggregateSql(): string
    {
        return 'SELECT status, COUNT(*) AS total, AVG(price) AS avg_price FROM products WHERE title ILIKE ? OR description ILIKE ? GROUP BY status';
    }

    protected function fulltextSearchSql(int $limit): ?string
    {
        return "SELECT id, title, status, price FROM products WHERE to_tsvector('english', coalesce(title, '') || ' ' || coalesce(description, '')) @@ plainto_tsquery('english', ?) LIMIT " . $limit;
    }

    protected function fulltextFilteredSearchSql(int $limit): ?string
    {
        return "SELECT id, title, status, price FROM products WHERE status = ? AND price >= ? AND to_tsvector('english', coalesce(title, '') || ' ' || coalesce(description, '')) @@ plainto_tsquery('english', ?) LIMIT " . $limit;
    }

    protected function fulltextCountSql(): ?string
    {
        return "SELECT COUNT(*) FROM products WHERE to_tsvector('english', coalesce(title, '') || ' ' || coalesce(description, '')) @@ plainto_tsquery('english', ?)";
    }

    protected function fulltextAggregateSql(): ?string
    {
        return "SELECT status, COUNT(*) AS total, AVG(price) AS avg_price FROM products WHERE to_tsvector('english', coalesce(title, '') || ' ' || coalesce(description, '')) @@ plainto_tsquery('english', ?) GROUP BY status";
    }
}
