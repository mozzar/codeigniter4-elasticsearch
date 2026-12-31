<?php

declare(strict_types=1);

namespace Tests\Support\Performance;

use PDO;
use PDOStatement;
use Throwable;

abstract class AbstractPdoCatalogEngine implements CatalogEngine
{
    protected ?PDO $pdo = null;

    private string $reason = '';

    public function available(): bool
    {
        try {
            $this->connect(false);
            $this->reason = '';
            $this->disconnect();

            return true;
        } catch (Throwable $exception) {
            $this->reason = $exception->getMessage();
            $this->disconnect();

            return false;
        }
    }

    public function unavailableReason(): string
    {
        return trim($this->reason);
    }

    public function version(): string
    {
        return (string) $this->pdo()->query($this->versionSql())->fetchColumn();
    }

    public function likeSearch(string $term, int $limit): int
    {
        $statement = $this->pdo()->prepare($this->likeSearchSql($limit));
        $statement->execute($this->likeBinds($term));

        return count($statement->fetchAll());
    }

    public function likeFilteredSearch(string $term, string $status, int $minPrice, int $limit): int
    {
        $statement = $this->pdo()->prepare($this->likeFilteredSearchSql($limit));
        $statement->execute([$status, $minPrice, ...$this->likeBinds($term)]);

        return count($statement->fetchAll());
    }

    public function likeCount(string $term): int
    {
        $statement = $this->pdo()->prepare($this->likeCountSql());
        $statement->execute($this->likeBinds($term));

        return (int) $statement->fetchColumn();
    }

    public function likeAggregate(string $term): int
    {
        $statement = $this->pdo()->prepare($this->likeAggregateSql());
        $statement->execute($this->likeBinds($term));

        return count($statement->fetchAll());
    }

    public function fulltextSearch(string $term, int $limit): ?int
    {
        $sql = $this->fulltextSearchSql($limit);

        if ($sql === null) {
            return null;
        }

        $statement = $this->pdo()->prepare($sql);
        $statement->execute($this->fulltextBinds($term));

        return count($statement->fetchAll());
    }

    public function fulltextFilteredSearch(string $term, string $status, int $minPrice, int $limit): ?int
    {
        $sql = $this->fulltextFilteredSearchSql($limit);

        if ($sql === null) {
            return null;
        }

        $statement = $this->pdo()->prepare($sql);
        $statement->execute([$status, $minPrice, ...$this->fulltextBinds($term)]);

        return count($statement->fetchAll());
    }

    public function fulltextCount(string $term): ?int
    {
        $sql = $this->fulltextCountSql();

        if ($sql === null) {
            return null;
        }

        $statement = $this->pdo()->prepare($sql);
        $statement->execute($this->fulltextBinds($term));

        return (int) $statement->fetchColumn();
    }

    public function fulltextAggregate(string $term): ?int
    {
        $sql = $this->fulltextAggregateSql();

        if ($sql === null) {
            return null;
        }

        $statement = $this->pdo()->prepare($sql);
        $statement->execute($this->fulltextBinds($term));

        return count($statement->fetchAll());
    }

    public function primaryKey(int $id): int
    {
        $statement = $this->pdo()->prepare('SELECT id FROM products WHERE id = ?');
        $statement->execute([$id]);

        return $statement->fetch() === false ? 0 : 1;
    }

    /**
     * @param list<array{id: int, title: string, description: string, status: string, price: int, sku: string}> $rows
     */
    public function insertBatch(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($rows), '(?, ?, ?, ?, ?, ?)'));
        $values       = [];

        foreach ($rows as $row) {
            array_push($values, $row['id'], $row['title'], $row['description'], $row['status'], $row['price'], $row['sku']);
        }

        $started = false;

        if (! $this->pdo()->inTransaction()) {
            $this->pdo()->beginTransaction();
            $started = true;
        }

        try {
            $this->pdo()->prepare(
                'INSERT INTO products (id, title, description, status, price, sku) VALUES ' . $placeholders,
            )->execute($values);

            if ($started) {
                $this->pdo()->commit();
            }
        } catch (Throwable $exception) {
            if ($started && $this->pdo()->inTransaction()) {
                $this->pdo()->rollBack();
            }

            throw $exception;
        }
    }

    protected function pdo(): PDO
    {
        if (! $this->pdo instanceof PDO) {
            $this->connect(true);
        }

        return $this->pdo;
    }

    protected function disconnect(): void
    {
        $this->pdo = null;
        gc_collect_cycles();
    }

    abstract protected function connect(bool $withDatabase): void;

    abstract protected function versionSql(): string;

    abstract protected function likeSearchSql(int $limit): string;

    abstract protected function likeFilteredSearchSql(int $limit): string;

    abstract protected function likeCountSql(): string;

    abstract protected function likeAggregateSql(): string;

    abstract protected function fulltextSearchSql(int $limit): ?string;

    abstract protected function fulltextFilteredSearchSql(int $limit): ?string;

    abstract protected function fulltextCountSql(): ?string;

    abstract protected function fulltextAggregateSql(): ?string;

    /**
     * @return list<string>
     */
    protected function likeBinds(string $term): array
    {
        $pattern = CatalogDataset::likePattern($term);

        return [$pattern, $pattern];
    }

    /**
     * @return list<string>
     */
    protected function fulltextBinds(string $term): array
    {
        return [$term];
    }

    protected function fetchCount(PDOStatement $statement): int
    {
        return count($statement->fetchAll());
    }
}
