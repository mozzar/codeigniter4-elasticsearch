<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\Publisher as BasePublisher;

class Publisher extends BasePublisher
{
    /**
     * @var array<string, string>
     */
    public $restrictions = [
        ROOTPATH => '*',
    ];
}
