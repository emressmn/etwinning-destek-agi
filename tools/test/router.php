<?php
// nginx benzetimi: dosya varsa onu sun, nokta ile başlayan dosyaları engelle, yoksa index.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('~/\.~', $path)) { http_response_code(403); echo '403'; return true; }
$file = $_SERVER['DOCUMENT_ROOT'] . $path;
if ($path !== '/' && is_file($file)) {
    if (str_ends_with($file, '.php')) { $_SERVER['SCRIPT_NAME'] = $path; chdir(dirname($file)); require $file; return true; }
    return false;
}
if (is_dir($file) && is_file($file . '/index.html')) { return false; }
chdir($_SERVER['DOCUMENT_ROOT']);
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
return true;
