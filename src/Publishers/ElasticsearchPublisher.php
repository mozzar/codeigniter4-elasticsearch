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

namespace Mozzar\Elasticsearch\Publishers;

use CodeIgniter\Publisher\Publisher;

/**
 * Publishes app/Config/Elasticsearch.php through php spark publish.
 */
class ElasticsearchPublisher extends Publisher
{
    protected $source;

    protected $destination;

    public function __construct(?string $source = null, ?string $destination = null)
    {
        $this->source      = $source ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'App';
        $this->destination = $destination ?? APPPATH . 'Config';

        parent::__construct($this->source, $this->destination);
    }

    public function publish(): bool
    {
        return $this->addPath('Elasticsearch.php')->merge(false);
    }
}
