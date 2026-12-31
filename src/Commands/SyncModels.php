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
use Mozzar\Elasticsearch\Config\Elasticsearch;
use Throwable;

/**
 * Spark command that reindexes models and processes the outbox.
 */
class SyncModels extends ElasticsearchCommand
{
    protected $name        = 'elasticsearch:sync-models';
    protected $description = 'Synchronizes searchable models and processes the outbox.';
    protected $usage       = 'elasticsearch:sync-models [model] [--retry] [--connection]';
    protected $arguments   = [
        'model' => 'Optional searchable model class',
    ];
    protected $options = [
        'retry'      => 'Retry failed outbox operations',
        'connection' => 'Named Elasticsearch connection',
    ];

    public function run(array $params)
    {
        try {
            $synced = 0;
            $modelClass = $this->argument($params, 0, 'model');
            $models     = $modelClass !== '' ? [$modelClass] : $this->configuredModels();

            $connection = $this->connectionOption();

            foreach ($models as $class) {
                $model = $this->models()->resolve($class);
                $count = $this->modelSynchronizer()->syncAll($model, 500, $connection);
                $synced += $count;
                CLI::write($class . ': ' . $count . ' document(s)', 'green');
            }

            $processed = $this->sync()->process();
            CLI::write('Processed outbox operations: ' . $processed);

            if (CLI::getOption('retry') !== null) {
                $retried = $this->sync()->retryFailed();
                CLI::write('Retried failed operations: ' . $retried);
            }

            if ($models === []) {
                CLI::write('No models were provided. Outbox processing still ran.', 'yellow');
            } else {
                CLI::write('Synchronized documents: ' . $synced, 'green');
            }

            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }
    }

    /**
     * @return list<string>
     */
    private function configuredModels(): array
    {
        $config = config('Elasticsearch');

        if (! $config instanceof Elasticsearch) {
            $config = config(Elasticsearch::class);
        }

        if (! $config instanceof Elasticsearch) {
            $config = new Elasticsearch();
        }

        $models = $config->sync['models'] ?? [];

        if (! is_array($models)) {
            return [];
        }

        return array_values(array_filter($models, static fn (mixed $model): bool => is_string($model) && $model !== ''));
    }
}
