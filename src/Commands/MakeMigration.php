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
use Config\Migrations;
use Throwable;

/**
 * Spark command that writes a CodeIgniter migration with Elasticsearch helpers.
 */
class MakeMigration extends ElasticsearchCommand
{
    protected $name        = 'elasticsearch:make-migration';
    protected $description = 'Creates a CodeIgniter migration with Elasticsearch index helpers.';
    protected $usage       = 'elasticsearch:make-migration <name>';
    protected $arguments   = [
        'name' => 'Migration class name, for example CreateProductsIndex',
    ];

    public function run(array $params)
    {
        $name = $this->argument($params, 0, 'name');
        $name = preg_replace('/[^A-Za-z0-9_]/', '', $name) ?? '';

        if ($name === '' || ! preg_match('/^[A-Za-z_]/', $name)) {
            CLI::error('Migration name is required.');

            return EXIT_ERROR;
        }

        try {
            $directory = rtrim(APPPATH, '\\/') . DIRECTORY_SEPARATOR . 'Database' . DIRECTORY_SEPARATOR . 'Migrations';

            if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
                CLI::error('Unable to create migration directory: ' . $directory);

                return EXIT_ERROR;
            }

            $format = 'Y-m-d-His_';
            $config = config(Migrations::class);

            if ($config instanceof Migrations && $config->timestampFormat !== '') {
                $format = $config->timestampFormat;
            }

            $filename = $directory . DIRECTORY_SEPARATOR . gmdate($format) . $name . '.php';

            if (is_file($filename)) {
                CLI::error('Migration file already exists: ' . $filename);

                return EXIT_ERROR;
            }

            $namespace = APP_NAMESPACE . '\\Database\\Migrations';
            $content   = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use CodeIgniter\Database\Migration;
use Mozzar\Elasticsearch\Database\ElasticsearchTrait;
use Mozzar\Elasticsearch\Index\IndexDefinition;
use Mozzar\Elasticsearch\Index\IndexMapping;

class {$name} extends Migration
{
    use ElasticsearchTrait;

    public function up()
    {
        \$this->addElasticIndex(
            (new IndexDefinition('example'))
                ->settings(['number_of_shards' => 1, 'number_of_replicas' => 0])
                ->mapping((new IndexMapping())->add('title', ['type' => 'text']))
        );
    }

    public function down()
    {
        \$this->dropElasticIndex('example');
    }
}

PHP;

            file_put_contents($filename, $content);
            CLI::write('Created migration: ' . $filename, 'green');

            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }
    }
}
