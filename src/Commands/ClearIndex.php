<?php

declare(strict_types=1);

/**
 * This file is part of the unofficial mozzar/codeigniter4-elasticsearch package.
 *
 * (c) moZZar
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Mozzar\Elasticsearch\Commands;

use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Spark command that removes documents and keeps the index.
 */
class ClearIndex extends ElasticsearchCommand
{
    protected $name        = 'elasticsearch:clear-index';
    protected $description = 'Removes documents from an index and keeps the index itself.';
    protected $usage       = 'elasticsearch:clear-index <index> [--connection]';
    protected $arguments   = [
        'index' => 'Index name',
    ];
    protected $options = [
        'connection' => 'Named Elasticsearch connection',
    ];

    public function run(array $params)
    {
        $index = $this->argument($params, 0, 'index');

        if ($index === '') {
            CLI::error('Index name is required.');

            return EXIT_ERROR;
        }

        try {
            $result = $this->indices($this->connectionOption())->clear($index);
            CLI::write('Cleared index: ' . $index . ' (deleted: ' . (int) ($result['deleted'] ?? 0) . ')', 'green');

            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }
    }
}
