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

namespace Mozzar\Elasticsearch\Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Package configuration for connections, sync, and bulk indexing.
 */
class Elasticsearch extends BaseConfig
{
    /**
     * Default connection name.
     */
    public string $default = 'main';

    /**
     * Named Elasticsearch connections. Each entry needs a running server host.
     *
     * @var array<string, array<string, mixed>>
     */
    public array $connections = [
        'main' => [
            'hosts' => [
                'http://localhost:9200',
            ],
            'username'        => '',
            'password'        => '',
            'apiKey'          => '',
            'sslCert'         => '',
            'sslKey'          => '',
            'caBundle'        => '',
            'sslVerification' => true,
            'timeout'         => 30,
            'retries'         => 2,
        ],
    ];

    /**
     * Default index used when a query or model does not set one.
     */
    public string $defaultIndex = '';

    /**
     * Model synchronization settings.
     *
     * @var array<string, mixed>
     */
    public array $sync = [
        'enabled'      => true,
        'mode'         => 'outbox',
        'auto_index'   => true,
        'auto_update'  => true,
        'auto_delete'  => true,
        'max_attempts' => 3,
        'on_failure'   => 'outbox',
        'outbox_table' => 'elasticsearch_outbox',
        'models'       => [],
    ];

    /**
     * @var array<string, mixed>
     */
    public array $bulk = [
        'enabled'    => true,
        'batch_size' => 500,
    ];
}
