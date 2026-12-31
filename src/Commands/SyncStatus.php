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
 * Spark command that prints outbox status counts.
 */
class SyncStatus extends ElasticsearchCommand
{
    protected $name        = 'elasticsearch:sync-status';
    protected $description = 'Shows Elasticsearch outbox synchronization status.';
    protected $usage       = 'elasticsearch:sync-status';

    public function run(array $params)
    {
        try {
            $status = $this->sync()->status();

            foreach ($status as $name => $count) {
                CLI::write(str_pad($name, 12) . $count);
            }

            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }
    }
}
