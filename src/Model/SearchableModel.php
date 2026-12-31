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

namespace Mozzar\Elasticsearch\Model;

use CodeIgniter\Model;

/**
 * CodeIgniter model base that registers Elasticsearch callbacks.
 */
abstract class SearchableModel extends Model
{
    use SearchableTrait;

    protected function initialize()
    {
        parent::initialize();
        $this->initializeSearchable();
    }
}
