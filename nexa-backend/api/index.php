<?php

// Pass the public URL to Laravel when Vercel rewrites it to this function.
if (isset($_GET['__nexa_route']) && is_string($_GET['__nexa_route'])) {
    $route = $_GET['__nexa_route'];
    unset($_GET['__nexa_route']);
    $query = http_build_query($_GET);
    $_SERVER['QUERY_STRING'] = $query;
    $_SERVER['REQUEST_URI'] = '/api/'.implode('/', array_map('rawurlencode', explode('/', $route)))
        .($query === '' ? '' : '?'.$query);
}
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';

// Laravel needs writable paths for package discovery and compiled email views.
$runtime = sys_get_temp_dir().'/nexa';
foreach (['cache', 'storage/framework/views', 'storage/framework/sessions', 'storage/framework/cache/data', 'storage/logs'] as $dir) {
    $path = $runtime.'/'.$dir;
    if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
        throw new RuntimeException('Cannot initialize Laravel runtime storage.');
    }
}
$_ENV['LARAVEL_STORAGE_PATH'] = $runtime.'/storage';
foreach (['APP_PACKAGES_CACHE' => 'packages', 'APP_SERVICES_CACHE' => 'services'] as $key => $name) {
    $_ENV[$key] = $runtime.'/cache/'.$name.'.php';
}
if ($certificate = getenv('MYSQL_CA_PEM')) {
    $path = $runtime.'/mysql-ca.pem';
    if (file_put_contents($path, $certificate, LOCK_EX) === false) {
        throw new RuntimeException('Cannot initialize database TLS.');
    }
    $_ENV['MYSQL_ATTR_SSL_CA'] = $path;
}
require __DIR__.'/../public/index.php';
