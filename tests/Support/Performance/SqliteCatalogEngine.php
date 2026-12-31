<?php

declare(strict_types=1);

namespace Tests\Support\Performance;

use PDO;

class SqliteCatalogEngine extends AbstractPdoCatalogEngine
{
    public function __construct(
        private readonly string $path = '',
    ) {
    }

    public function name(): string
    {
        return 'sqlite';
    }

    public function driver(): string
    {
        return 'SQLite3';
    }

    public function setup(): void
    {
        $path = $this->databasePath();

        $this->disconnect();

        if ($path !== ':memory:' && is_file($path)) {
            $this->deleteDatabaseFile($path);
        }

        $this->connect(true);
        $this->pdo()->exec(
            'CREATE TABLE products (
                id INTEGER NOT NULL PRIMARY KEY,
                title TEXT NOT NULL,
                description TEXT NOT NULL,
                status TEXT NOT NULL,
                price INTEGER NOT NULL,
                sku TEXT NOT NULL
            )',
        );
        $this->pdo()->exec('CREATE INDEX products_status_idx ON products (status)');
        $this->pdo()->exec('CREATE INDEX products_price_idx ON products (price)');
        $this->pdo()->exec("CREATE VIRTUAL TABLE products_fts USING fts5(title, description, tokenize = 'porter')");
    }

    public function teardown(): void
    {
        $this->disconnect();
        $path = $this->databasePath();

        if ($path !== ':memory:' && is_file($path)) {
            $this->deleteDatabaseFile($path);
        }
    }

    /**
     * @param list<array{id: int, title: string, description: string, status: string, price: int, sku: string}> $rows
     */
    public function insertBatch(array $rows): void
    {
        $this->pdo()->beginTransaction();

        try {
            parent::insertBatch($rows);

            $statement = $this->pdo()->prepare('INSERT INTO products_fts(rowid, title, description) VALUES (?, ?, ?)');

            foreach ($rows as $row) {
                $statement->execute([$row['id'], $row['title'], $row['description']]);
            }

            $this->pdo()->commit();
        } catch (\Throwable $exception) {
            $this->pdo()->rollBack();

            throw $exception;
        }
    }

    public function afterLoad(): void
    {
    }

    protected function connect(bool $withDatabase): void
    {
        $this->pdo = new PDO('sqlite:' . $this->databasePath(), null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    protected function versionSql(): string
    {
        return 'SELECT sqlite_version()';
    }

    protected function likeSearchSql(int $limit): string
    {
        return 'SELECT id, title, status, price FROM products WHERE title LIKE ? OR description LIKE ? ORDER BY id ASC LIMIT ' . $limit;
    }

    protected function likeFilteredSearchSql(int $limit): string
    {
        return 'SELECT id, title, status, price FROM products WHERE status = ? AND price >= ? AND (title LIKE ? OR description LIKE ?) ORDER BY id ASC LIMIT ' . $limit;
    }

    protected function likeCountSql(): string
    {
        return 'SELECT COUNT(*) FROM products WHERE title LIKE ? OR description LIKE ?';
    }

    protected function likeAggregateSql(): string
    {
        return 'SELECT status, COUNT(*) AS total, AVG(price) AS avg_price FROM products WHERE title LIKE ? OR description LIKE ? GROUP BY status';
    }

    protected function fulltextSearchSql(int $limit): ?string
    {
        return 'SELECT rowid FROM products_fts WHERE products_fts MATCH ? LIMIT ' . $limit;
    }

    protected function fulltextFilteredSearchSql(int $limit): ?string
    {
        return 'SELECT products.id FROM products INNER JOIN products_fts ON products_fts.rowid = products.id WHERE products.status = ? AND products.price >= ? AND products_fts MATCH ? LIMIT ' . $limit;
    }

    protected function fulltextCountSql(): ?string
    {
        return 'SELECT COUNT(*) FROM products_fts WHERE products_fts MATCH ?';
    }

    protected function fulltextAggregateSql(): ?string
    {
        return 'SELECT products.status, COUNT(*) AS total, AVG(products.price) AS avg_price FROM products INNER JOIN products_fts ON products_fts.rowid = products.id WHERE products_fts MATCH ? GROUP BY products.status';
    }

    private function databasePath(): string
    {
        if ($this->path !== '') {
            return $this->path;
        }

        return WRITEPATH . 'ci4_es_bench.sqlite';
    }

    private function deleteDatabaseFile(string $path): void
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            if (! is_file($path) || @unlink($path)) {
                return;
            }

            usleep(50_000);
            gc_collect_cycles();
        }

        if (is_file($path) && ! unlink($path)) {
            throw new \RuntimeException('Unable to remove SQLite benchmark database: ' . $path);
        }
    }
}
