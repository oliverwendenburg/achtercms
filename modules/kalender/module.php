<?php
// Modul "Kalender": /termine.ics zum Abonnieren. Die Termine liefert das Theme:
// theme()['termine'] ist eine Funktion, die je Termin titel, datum (JJJJ-MM-TT), zeit (HH:MM), ort und hinweis zurückgibt.
require_once __DIR__.'/kalender.php';
return function (string $path): bool {
    global $config;
    $quelle = theme()['termine'] ?? null;
    if ($path !== 'termine.ics' || !is_callable($quelle)) return false;
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: inline; filename="termine.ics"');
    header('Cache-Control: max-age=3600');
    print kalender_ics($quelle(true), $config['name'], kalender_host());
    return true;
};
