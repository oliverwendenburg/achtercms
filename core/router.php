<?php
// Nur zum lokalen Ausprobieren ohne Apache, bildet die .htaccess nach:
//   php -S localhost:8000 -t meine-site achtercms/core/router.php
$p = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = $_SERVER['DOCUMENT_ROOT'];
if (preg_match('~^/(data|content|core|modules)(/|$)|^/config\.php|/\.~i', $p)) { http_response_code(403); return true; }
if ($p !== '/' && is_file($root.$p) && !str_ends_with(strtolower($p), '.php')) return false;
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root.'/index.php';
