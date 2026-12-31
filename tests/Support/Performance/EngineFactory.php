<?php

declare(strict_types=1);

namespace Tests\Support\Performance;

final class EngineFactory
{
    /**
     * @return list<CatalogEngine>
     */
    public static function all(string $database = 'ci4_es_bench'): array
    {
        return [
            new MysqlCatalogEngine('mysql', '127.0.0.1', 3306, 'root', 'root', $database),
            new MysqlCatalogEngine('mariadb', '127.0.0.1', 3309, 'root', 'root', $database),
            new PostgresCatalogEngine(database: $database),
            new SqliteCatalogEngine(),
            new SqlsrvCatalogEngine(database: $database),
            new Oci8CatalogEngine(),
        ];
    }

    /**
     * @return list<string>
     */
    public static function ci4Drivers(): array
    {
        return ['MySQLi', 'Postgre', 'SQLite3', 'SQLSRV', 'OCI8'];
    }
}
