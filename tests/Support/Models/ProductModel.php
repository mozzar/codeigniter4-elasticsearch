<?php

declare(strict_types=1);

namespace Tests\Support\Models;

use Mozzar\Elasticsearch\Model\ElasticsearchModel;

class ProductModel extends ElasticsearchModel
{
    protected $table            = 'products';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields    = ['title', 'status', 'price'];
    protected $useTimestamps    = false;

    public string $elasticsearchIndex = 'ci4_es_products';
}
