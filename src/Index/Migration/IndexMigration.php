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

namespace Mozzar\Elasticsearch\Index\Migration;

use CodeIgniter\Database\Migration;
use Mozzar\Elasticsearch\Database\ElasticsearchTrait;

/**
 * Optional migration base class that already uses ElasticsearchTrait.
 *
 * A regular CodeIgniter migration can use ElasticsearchTrait directly.
 */
abstract class IndexMigration extends Migration
{
    use ElasticsearchTrait;
}
