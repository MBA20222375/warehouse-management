<?php
// Router for PHP's built-in server: serve real files from public/, else Laravel.
$public = getcwd().'/public';
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
if ($path !== '/' && is_file($public.$path)) {
    return false;
}
require $public.'/index.php';
