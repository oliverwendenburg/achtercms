<?php
// Modul "Suche": /suche?q=…&s=2
// In config.php vor anderen Modulen eintragen, damit suche_formular() auch auf deren Seiten verfügbar ist.
require_once __DIR__.'/suche.php';
return function (string $path): bool {
    if ($path !== 'suche') return false;
    $q = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
    $r = suche($q, is_string($_GET['s'] ?? null) ? (int)$_GET['s'] : 1);
    header('X-Robots-Tag: noindex');
    view('suche', ['title' => 'Suche', 'suche' => $r]);
    return true;
};
