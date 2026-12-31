<?php

declare(strict_types=1);

$rows       = $argv[1] ?? '50000';
$iterations = $argv[2] ?? '80';

putenv('BENCHMARK_ROWS=' . $rows);
putenv('BENCHMARK_ITERATIONS=' . $iterations);
$_ENV['BENCHMARK_ROWS']        = $rows;
$_ENV['BENCHMARK_ITERATIONS']  = $iterations;

$phpunit = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'phpunit' . DIRECTORY_SEPARATOR . 'phpunit' . DIRECTORY_SEPARATOR . 'phpunit';
$config  = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'phpunit.benchmark.xml.dist';

passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($phpunit) . ' -c ' . escapeshellarg($config), $code);

exit($code);
