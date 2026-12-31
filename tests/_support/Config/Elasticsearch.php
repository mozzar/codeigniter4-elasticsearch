<?php

declare(strict_types=1);

namespace Config;

use Mozzar\Elasticsearch\Config\Elasticsearch as BaseElasticsearch;

class Elasticsearch extends BaseElasticsearch
{
    public function __construct()
    {
        parent::__construct();

        $this->connections['main']['timeout'] = 30;
        $this->connections['main']['retries'] = 1;
    }
}
