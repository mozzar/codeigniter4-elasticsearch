<?php

declare(strict_types=1);

namespace Tests\Support\Performance;

use PDO;

class MysqlCatalogEngine extends AbstractPdoCatalogEngine
{
    public function __construct(
        private readonly string $name,
        private readonly string $host = '127.0.0.1',
        private readonly int $port = 3306,
        private readonly string $user = 'root',
        private readonly string $password = 'root',
        private readonly string $database = 'ci4_es_bench',
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function driver(): string
    {
        return 'MySQLi';
    }

    public function setup(): void
    {
        $this->connect(false);
        $this->pdo()->exec('DROP DATABASE IF EXISTS ' . $this->database);
        $this->pdo()->exec('CREATE DATABASE ' . $this->database . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $this->disconnect();
        $this->connect(true);
        $this->pdo()->exec(
            'CREATE TABLE products (
                id INT NOT NULL PRIMARY KEY,
                title VARCHAR(191) NOT NULL,
                description TEXT NOT NULL,
                status VARCHAR(32) NOT NULL,
                price INT NOT NULL,
                sku VARCHAR(64) NOT NULL,
                KEY idx_status (status),
                KEY idx_price (price),
                FULLTEXT KEY ft_text (title, description)
            ) ENGINE=InnoDB',
        );
    }

    public function teardown(): void
    {
        try {
            $this->connect(false);
            $this->pdo()->exec('DROP DATABASE IF EXISTS ' . $this->database);
        } catch (\Throwable) {
        }

        $this->disconnect();
    }

    public function afterLoad(): void
    {
    }

    protected function connect(bool $withDatabase): void
    {
        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $this->host, $this->port);

        if ($withDatabase) {
            $dsn .= ';dbname=' . $this->database;
        }

        $password = $this->password;
        $last     = null;

        foreach (array_unique([$password, 'root', '']) as $candidate) {
            try {
                $this->pdo = new PDO($dsn, $this->user, $candidate, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_TIMEOUT            => 3,
                ]);

                return;
            } catch (\Throwable $exception) {
                $last = $exception;
            }
        }

        throw $last ?? new \RuntimeException('Unable to connect to ' . $this->name);
    }

    protected function versionSql(): string
    {
        return 'SELECT VERSION()';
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
        return 'SELECT id, title, status, price FROM products WHERE MATCH(title, description) AGAINST (? IN NATURAL LANGUAGE MODE) LIMIT ' . $limit;
    }

    protected function fulltextFilteredSearchSql(int $limit): ?string
    {
        return 'SELECT id, title, status, price FROM products WHERE status = ? AND price >= ? AND MATCH(title, description) AGAINST (? IN NATURAL LANGUAGE MODE) LIMIT ' . $limit;
    }

    protected function fulltextCountSql(): ?string
    {
        return 'SELECT COUNT(*) FROM products WHERE MATCH(title, description) AGAINST (? IN NATURAL LANGUAGE MODE)';
    }

    protected function fulltextAggregateSql(): ?string
    {
        return 'SELECT status, COUNT(*) AS total, AVG(price) AS avg_price FROM products WHERE MATCH(title, description) AGAINST (? IN NATURAL LANGUAGE MODE) GROUP BY status';
    }
}
