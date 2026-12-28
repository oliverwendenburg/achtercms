<?php
// Kalenderdatei nach RFC 5545.
function kalender_host(): string { return preg_replace('/[^A-Za-z0-9.:\[\]-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')); }
// Adresse zum Abonnieren: webcal:// öffnet die Kalender-App, https:// dient zum Einfügen von Hand
function kalender_url(string $schema = 'webcal'): string { global $base; return $schema.'://'.kalender_host().$base.'termine.ics'; }
// Sonderzeichen maskieren
function kalender_text(string $s): string { return str_replace(['\\', ';', ',', "\r", "\n"], ['\\\\', '\;', '\,', '', '\n'], $s); }
// Zeilen auf 75 Byte umbrechen, ohne Umlaute zu zerteilen
function kalender_zeile(string $z): string {
    $aus = '';
    while (strlen($z) > 74) { $teil = mb_strcut($z, 0, 74); $aus .= "$teil\r\n "; $z = substr($z, strlen($teil)); }
    return "$aus$z\r\n";
}
// Mit Uhrzeit (HH:MM) zwei Stunden ab Beginn, ohne wird es ein ganztägiger Termin
function kalender_termin(array $t, string $host): array {
    $z = ['BEGIN:VEVENT', 'UID:'.substr(sha1($t['datum'].'|'.$t['titel']), 0, 20).'@'.$host, 'DTSTAMP:'.gmdate('Ymd\THis\Z')];
    if (preg_match('/^\d\d:\d\d$/', $t['zeit'] ?? '')) {
        $beginn = new DateTimeImmutable("{$t['datum']} {$t['zeit']}", new DateTimeZone('Europe/Berlin'));
        $utc = fn($d) => $d->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
        array_push($z, 'DTSTART:'.$utc($beginn), 'DTEND:'.$utc($beginn->modify('+2 hours')));
    } else array_push($z, 'DTSTART;VALUE=DATE:'.str_replace('-', '', $t['datum']), 'DTEND;VALUE=DATE:'.date('Ymd', strtotime($t['datum'].' +1 day')));
    $z[] = 'SUMMARY:'.kalender_text($t['titel']);
    foreach (['ort' => 'LOCATION', 'hinweis' => 'DESCRIPTION'] as $feld => $art) if (($t[$feld] ?? '') !== '') $z[] = "$art:".kalender_text($t[$feld]);
    $z[] = 'END:VEVENT';
    return $z;
}
// Die ganze Datei
function kalender_ics(array $termine, string $name, string $host): string {
    $z = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//AchterCMS//Termine//DE', 'CALSCALE:GREGORIAN', 'X-WR-CALNAME:'.kalender_text($name), 'REFRESH-INTERVAL;VALUE=DURATION:PT12H', 'X-PUBLISHED-TTL:PT12H'];
    foreach ($termine as $t) array_push($z, ...kalender_termin($t, $host));
    $z[] = 'END:VCALENDAR';
    return implode('', array_map('kalender_zeile', $z));
}
