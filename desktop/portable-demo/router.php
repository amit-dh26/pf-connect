<?php

$public = realpath(__DIR__.'/app/public');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$file = realpath($public.$path);
if ($path !== '/' && $file && str_starts_with(str_replace('\\', '/', $file), str_replace('\\', '/', $public).'/') && is_file($file) && ! str_starts_with(basename($file), '.')) {
    return false;
}
require $public.'/index.php';
