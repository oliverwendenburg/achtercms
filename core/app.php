<?php
// AchterCMS: Einstieg. Die Site-index.php setzt SITE und bindet diese Datei ein.
declare(strict_types=1);
require __DIR__.'/store.php';
require __DIR__.'/andocken.php';
require __DIR__.'/auth.php';
require __DIR__.'/html.php';
require __DIR__.'/media.php';
require __DIR__.'/felder.php';
require __DIR__.'/dateien.php';
require __DIR__.'/bloecke.php';
require __DIR__.'/fassungen.php';
require __DIR__.'/liste.php';
require __DIR__.'/admin.php';
require __DIR__.'/admin-baum.php';
require __DIR__.'/admin-struktur.php';
require __DIR__.'/admin-editor.php';
require __DIR__.'/admin-konten.php';
require __DIR__.'/template.php';
require __DIR__.'/frontend.php';

$config = require SITE.'/config.php';
date_default_timezone_set($config['zeitzone'] ?? 'Europe/Berlin');   // sonst gilt oft UTC
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/').'/';
$_SERVER['REQUEST_URI'] = '/'.ltrim($_SERVER['REQUEST_URI'], '/');
$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$path = trim(str_starts_with($path, $base) ? substr($path, strlen($base)) : $path, '/');

ini_set('display_errors', '0');
// Unerwartete Fehler melden statt eine leere Antwort zu geben; das Backend zeigt den Text an
set_exception_handler(function (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    $text = 'Das hat nicht geklappt, vermutlich beim Speichern (voller Speicher oder fehlende Rechte). Bitte den Text sichern.';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') { header('Content-Type: application/json'); echo json_encode(['error' => $text]); }
    else { header('Content-Type: text/plain; charset=utf-8'); echo 'Fehler auf dem Server. Bitte später erneut versuchen.'; }
});
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
if (preg_match('~^(data|core|content|modules)(/|$)~', $path)) { http_response_code(403); exit; }
if (str_starts_with($path, 'theme/')) asset_serve($path);
if ($path === 'logo') logo_serve();
// Dateien des Backends; Skripte lädt admin_page in dieser Reihenfolge
const BACKEND_DATEIEN = ['admin.css' => 'text/css', 'admin.js' => 'text/javascript',
    'felder.js' => 'text/javascript', 'dateien.js' => 'text/javascript', 'links.js' => 'text/javascript', 'schreiben.js' => 'text/javascript', 'editor.js' => 'text/javascript', 'icon.svg' => 'image/svg+xml'];
if (isset(BACKEND_DATEIEN[$path])) {
    header('Content-Type: '.BACKEND_DATEIEN[$path].'; charset=utf-8');
    header('Cache-Control: '.(isset($_GET['v']) ? 'max-age=31536000' : 'no-cache'));   // mit ?v=… ändert sich die Adresse bei jedem Update
    readfile(__DIR__.'/'.$path); exit;
}
andocken();   // fehlt ein Modul, endet der Aufruf hier
if (isset(modul_dateien()[$path])) {
    header('Content-Type: '.(str_ends_with($path, '.js') ? 'text/javascript' : 'text/css').'; charset=utf-8');
    header('Cache-Control: '.(isset($_GET['v']) ? 'max-age=31536000' : 'no-cache'));
    readfile(modul_dateien()[$path]); exit;
}
zugang_pruefen($path);
if (str_starts_with($path, 'media/')) media_serve($path);
if (in_array('archiv', $config['modules'] ?? [], true) && artikel_an()) ensure_archive();
if ($path === 'admin' || str_starts_with($path, 'admin/')) admin_route(substr($path, 6));
else frontend_route($path);
