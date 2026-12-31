<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Modules\Modules as BaseModules;

class Modules extends BaseModules
{
    public $enabled = true;

    public $discoverInComposer = true;

    /**
     * @var array{only?: list<string>, exclude?: list<string>}
     */
    public $composerPackages = [];

    /**
     * @var list<string>
     */
    public $aliases = [
        'events',
        'registrars',
        'routes',
        'services',
    ];
}
