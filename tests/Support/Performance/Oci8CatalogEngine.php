<?php

declare(strict_types=1);

namespace Tests\Support\Performance;

use PDO;
use Throwable;

class Oci8CatalogEngine extends AbstractPdoCatalogEngine
{
    private bool $fulltext = false;

    public function __construct(
        private readonly string $dsn = 'oci:dbname=127.0.0.1:1521/FREEPDB1;charset=AL32UTF8',
        private readonly string $user = 'root',
        private readonly string $password = 'root',
    ) {
    }

    public function name(): string
    {
        return 'oci8';
    }

    public function driver(): string
    {
        return 'OCI8';
    }

    public function available(): bool
    {
        if (! extension_loaded('pdo_oci')) {
            return false;
        }

        return parent::available();
    }

    public function unavailableReason(): string
    {
        if (! extension_loaded('pdo_oci')) {
            return 'pdo_oci is not loaded.';
        }

        return parent::unavailableReason();
    }

    public function setup(): void
    {
        $this->fulltext = false;
        $this->connect(true);

        try {
            $this->pdo()->exec('DROP INDEX products_ft');
        } catch (Throwable) {
        }

        try {
            $this->pdo()->exec('DROP INDEX products_ft_desc');
        } catch (Throwable) {
        }

        try {
            $this->pdo()->exec('DROP TABLE products');
        } catch (Throwable) {
        }

        $this->pdo()->exec(
            'CREATE TABLE products (
                id NUMBER(11) NOT NULL PRIMARY KEY,
                title VARCHAR2(191) NOT NULL,
                description CLOB NOT NULL,
                status VARCHAR2(32) NOT NULL,
                price NUMBER(11) NOT NULL,
                sku VARCHAR2(64) NOT NULL
            )',
        );
    }

    public function teardown(): void
    {
        try {
            $this->connect(true);
            try {
                $this->pdo()->exec('DROP INDEX products_ft');
            } catch (Throwable) {
            }
            try {
                $this->pdo()->exec('DROP INDEX products_ft_desc');
            } catch (Throwable) {
            }
            $this->pdo()->exec('DROP TABLE products');
        } catch (Throwable) {
        }

        $this->fulltext = false;
        $this->disconnect();
    }

    public function afterLoad(): void
    {
        $this->pdo()->exec('CREATE INDEX products_status_idx ON products (status)');
        $this->pdo()->exec('CREATE INDEX products_price_idx ON products (price)');

        try {
            $this->pdo()->exec('CREATE INDEX products_ft ON products(title) INDEXTYPE IS CTXSYS.CONTEXT');
            $this->pdo()->exec('CREATE INDEX products_ft_desc ON products(description) INDEXTYPE IS CTXSYS.CONTEXT');
            $this->fulltext = true;
        } catch (Throwable) {
            $this->fulltext = false;
        }
    }

    protected function connect(bool $withDatabase): void
    {
        if (! extension_loaded('pdo_oci')) {
            throw new \RuntimeException('pdo_oci is not loaded.');
        }

        $this->pdo = new PDO($this->dsn, $this->user, $this->password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    protected function versionSql(): string
    {
        return 'SELECT banner FROM v$version WHERE ROWNUM = 1';
    }

    protected function likeSearchSql(int $limit): string
    {
        return 'SELECT id, title, status, price FROM products WHERE title LIKE ? OR description LIKE ? ORDER BY id ASC FETCH FIRST ' . $limit . ' ROWS ONLY';
    }

    protected function likeFilteredSearchSql(int $limit): string
    {
        return 'SELECT id, title, status, price FROM products WHERE status = ? AND price >= ? AND (title LIKE ? OR description LIKE ?) ORDER BY id ASC FETCH FIRST ' . $limit . ' ROWS ONLY';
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

        return 'SELECT id, title, status, price FROM products WHERE CONTAINS(title, ?) > 0 OR CONTAINS(description, ?) > 0 ORDER BY id ASC FETCH FIRST ' . $limit . ' ROWS ONLY';
    }

    protected function fulltextFilteredSearchSql(int $limit): ?string
    {
        if (! $this->fulltext) {
            return null;
        }

        return 'SELECT id, title, status, price FROM products WHERE status = ? AND price >= ? AND (CONTAINS(title, ?) > 0 OR CONTAINS(description, ?) > 0) ORDER BY id ASC FETCH FIRST ' . $limit . ' ROWS ONLY';
    }

    protected function fulltextCountSql(): ?string
    {
        if (! $this->fulltext) {
            return null;
        }

        return 'SELECT COUNT(*) FROM products WHERE CONTAINS(title, ?) > 0 OR CONTAINS(description, ?) > 0';
    }

    protected function fulltextAggregateSql(): ?string
    {
        if (! $this->fulltext) {
            return null;
        }

        return 'SELECT status, COUNT(*) AS total, AVG(price) AS avg_price FROM products WHERE CONTAINS(title, ?) > 0 OR CONTAINS(description, ?) > 0 GROUP BY status';
    }

    /**
     * @return list<string>
     */
    protected function fulltextBinds(string $term): array
    {
        return [$term, $term];
    }
}
