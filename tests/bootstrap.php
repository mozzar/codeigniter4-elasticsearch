<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

define('ENVIRONMENT', 'testing');
define('CI_DEBUG', true);
define('APP_NAMESPACE', 'App');
define('HOMEPATH', realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR);
define('APPPATH', realpath(__DIR__ . '/_support') . DIRECTORY_SEPARATOR);
define('ROOTPATH', HOMEPATH);
define('SYSTEMPATH', realpath(__DIR__ . '/../vendor/codeigniter4/framework/system') . DIRECTORY_SEPARATOR);
define('WRITEPATH', realpath(__DIR__ . '/_support/writable') . DIRECTORY_SEPARATOR);
define('TESTPATH', realpath(__DIR__) . DIRECTORY_SEPARATOR);
define('CONFIGPATH', APPPATH . 'Config' . DIRECTORY_SEPARATOR);
define('FCPATH', HOMEPATH);
define('SUPPORTPATH', APPPATH);
define('COMPOSER_PATH', realpath(__DIR__ . '/../vendor/autoload.php'));
define('VENDORPATH', realpath(__DIR__ . '/../vendor') . DIRECTORY_SEPARATOR);

require_once APPPATH . 'Config/Constants.php';

require SYSTEMPATH . 'Common.php';
require_once SYSTEMPATH . 'Autoloader/Autoloader.php';
require_once SYSTEMPATH . 'Config/BaseService.php';
require_once SYSTEMPATH . 'Config/Services.php';
require_once APPPATH . 'Config/Services.php';
require_once APPPATH . 'Config/Modules.php';
require_once APPPATH . 'Config/Autoload.php';

spl_autoload_register(static function (string $class): void {
    if (! str_starts_with($class, 'Config\\')) {
        return;
    }

    $file = CONFIGPATH . str_replace('\\', DIRECTORY_SEPARATOR, substr($class, 7)) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

CodeIgniter\Config\Services::autoloader()
    ->initialize(new Config\Autoload(), new Config\Modules())
    ->register();
