<?php
// Modul "Statistik": zählt Aufrufe und Besucher öffentlicher Seiten. Ohne Cookies, IP-Adressen werden nicht gespeichert.
// In config.php als erstes Modul eintragen.
require_once __DIR__.'/statistik.php';
return function (string $path): bool {
    static $an = false;
    if (!$an) { $an = true; register_shutdown_function('statistik_zaehlen', $path); }
    return false;
};
