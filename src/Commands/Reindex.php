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
 * Spark command that copies searchable model rows into an index.
 */
class Reindex extends ElasticsearchCommand
{
    protected $name        = 'elasticsearch:reindex';
    protected $description = 'Reindexes all records from a searchable model.';
    protected $usage       = 'elasticsearch:reindex <model> [--fresh] [--connection]';
    protected $arguments   = [
        'model' => 'Searchable model class',
    ];
    protected $options = [
        'fresh'      => 'Delete and recreate the target index before reindexing',
        'connection' => 'Named Elasticsearch connection',
    ];

    public function run(array $params)
    {
        $modelClass = $this->argument($params, 0, 'model');

        if ($modelClass === '') {
            CLI::error('Model class is required.');

            return EXIT_ERROR;
        }

        try {
            $model = $this->models()->resolve($modelClass);
            $index = method_exists($model, 'searchIndex') ? (string) $model->searchIndex() : '';

            if ($index === '') {
                CLI::error('Unable to resolve the model index.');

                return EXIT_ERROR;
            }

            $connection = $this->connectionOption() ?? (method_exists($model, 'searchConnection') ? ($model->searchConnection() ?: null) : null);
            $indices    = $this->indices($connection);

            if (CLI::getOption('fresh') !== null) {
                $indices->recreate($index);
            } elseif (! $indices->exists($index)) {
                $indices->create($index);
            }

            $synced = $this->modelSynchronizer()->syncAll($model, 500, $connection);
            CLI::write('Reindexed ' . $synced . ' document(s) into ' . $index, 'green');

            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }
    }
}
