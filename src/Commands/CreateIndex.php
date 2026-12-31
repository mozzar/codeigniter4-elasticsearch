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
 * Spark command that creates an Elasticsearch index.
 */
class CreateIndex extends ElasticsearchCommand
{
    protected $name        = 'elasticsearch:create-index';
    protected $description = 'Creates an Elasticsearch index.';
    protected $usage       = 'elasticsearch:create-index <index> [--connection]';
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
            $indices = $this->indices($this->connectionOption());

            if ($indices->exists($index)) {
                CLI::write('Index already exists: ' . $index, 'yellow');

                return EXIT_SUCCESS;
            }

            $indices->create($index);
            CLI::write('Created index: ' . $index, 'green');

            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }
    }
}
