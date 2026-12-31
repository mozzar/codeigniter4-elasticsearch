<?php

declare(strict_types=1);

namespace Tests\Support\Performance;

use PDO;
use Throwable;

class SqlsrvCatalogEngine extends AbstractPdoCatalogEngine
{
    private bool $fulltext = false;

    public function __construct(
        private readonly string $server = '127.0.0.1,1433',
        private readonly string $user = 'sa',
        private readonly string $password = 'root',
        private readonly string $database = 'ci4_es_bench',
    ) {
    }

    public function name(): string
    {
        return 'sqlsrv';
    }

    public function driver(): string
    {
        return 'SQLSRV';
    }

    public function available(): bool
    {
        if (! extension_loaded('pdo_sqlsrv')) {
            return false;
        }

        return parent::available();
    }

    public function unavailableReason(): string
    {
        if (! extension_loaded('pdo_sqlsrv')) {
            return 'pdo_sqlsrv is not loaded.';
        }

        return parent::unavailableReason();
    }

    public function setup(): void
    {
        $this->fulltext = false;
        $this->connect(false);
        $this->pdo()->exec("IF DB_ID('" . $this->database . "') IS NOT NULL BEGIN ALTER DATABASE [" . $this->database . "] SET SINGLE_USER WITH ROLLBACK IMMEDIATE; DROP DATABASE [" . $this->database . "]; END");
        $this->pdo()->exec('CREATE DATABASE [' . $this->database . ']');
        $this->disconnect();
        $this->connect(true);
        $this->pdo()->exec(
            'CREATE TABLE products (
                id INT NOT NULL,
                title NVARCHAR(191) NOT NULL,
                description NVARCHAR(MAX) NOT NULL,
                status NVARCHAR(32) NOT NULL,
                price INT NOT NULL,
                sku NVARCHAR(64) NOT NULL,
                CONSTRAINT pk_products PRIMARY KEY (id)
            )',
        );
        $this->pdo()->exec('CREATE INDEX products_status_idx ON products (status)');
        $this->pdo()->exec('CREATE INDEX products_price_idx ON products (price)');
    }

    public function teardown(): void
    {
        try {
            $this->connect(false);
            $this->pdo()->exec("IF DB_ID('" . $this->database . "') IS NOT NULL BEGIN ALTER DATABASE [" . $this->database . "] SET SINGLE_USER WITH ROLLBACK IMMEDIATE; DROP DATABASE [" . $this->database . "]; END");
        } catch (Throwable) {
        }

        $this->fulltext = false;
        $this->disconnect();
    }

    public function afterLoad(): void
    {
        try {
            $this->pdo()->exec("IF NOT EXISTS (SELECT 1 FROM sys.fulltext_catalogs WHERE name = N'ft_products') CREATE FULLTEXT CATALOG ft_products");
            $this->pdo()->exec("CREATE FULLTEXT INDEX ON products(title LANGUAGE 1033, description LANGUAGE 1033) KEY INDEX pk_products ON ft_products WITH CHANGE_TRACKING OFF, NO POPULATION");
            $this->pdo()->exec('ALTER FULLTEXT INDEX ON products START FULL POPULATION');
            $this->waitForFulltext();
            $this->fulltext = true;
        } catch (Throwable) {
            $this->fulltext = false;
        }
    }

    protected function connect(bool $withDatabase): void
    {
        if (! extension_loaded('pdo_sqlsrv')) {
            throw new \RuntimeException('pdo_sqlsrv is not loaded.');
        }

        $dsn = 'sqlsrv:Server=' . $this->server . ';TrustServerCertificate=1';

        if ($withDatabase) {
            $dsn .= ';Database=' . $this->database;
        }

        $this->pdo = new PDO($dsn, $this->user, $this->password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    protected function versionSql(): string
    {
        return 'SELECT @@VERSION';
    }

    protected function likeSearchSql(int $limit): string
    {
        return 'SELECT TOP ' . $limit . ' id, title, status, price FROM products WHERE title LIKE ? OR description LIKE ? ORDER BY id ASC';
    }

    protected function likeFilteredSearchSql(int $limit): string
    {
        return 'SELECT TOP ' . $limit . ' id, title, status, price FROM products WHERE status = ? AND price >= ? AND (title LIKE ? OR description LIKE ?) ORDER BY id ASC';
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
        if (! $this->fulltext) {
            return null;
        }

        return 'SELECT TOP ' . $limit . ' id, title, status, price FROM products WHERE CONTAINS((title, description), ?) ORDER BY id ASC';
    }

    protected function fulltextFilteredSearchSql(int $limit): ?string
    {
        if (! $this->fulltext) {
            return null;
        }

        return 'SELECT TOP ' . $limit . ' id, title, status, price FROM products WHERE status = ? AND price >= ? AND CONTAINS((title, description), ?) ORDER BY id ASC';
    }

    protected function fulltextCountSql(): ?string
    {
        if (! $this->fulltext) {
            return null;
        }

        return 'SELECT COUNT(*) FROM products WHERE CONTAINS((title, description), ?)';
    }

    protected function fulltextAggregateSql(): ?string
    {
        if (! $this->fulltext) {
            return null;
        }

        return 'SELECT status, COUNT(*) AS total, AVG(price) AS avg_price FROM products WHERE CONTAINS((title, description), ?) GROUP BY status';
    }

    private function waitForFulltext(): void
    {
        $deadline = time() + 30;

        while (time() < $deadline) {
            $status = (int) $this->pdo()->query("SELECT FULLTEXTCATALOGPROPERTY('ft_products', 'PopulateStatus')")->fetchColumn();

            if ($status === 0) {
                return;
            }

            usleep(200_000);
        }

        throw new \RuntimeException('SQL Server full-text population did not finish.');
    }
}
