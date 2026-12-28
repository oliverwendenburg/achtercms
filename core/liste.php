<?php
// Wiederverwendbare Liste für den Admin-Bereich (Artikel, Benutzer, Module).

// Kopf über einer Liste: Titel, Anzahl und rechts Schaltflächen oder Suche
function liste_kopf(string $titel, string $zahl, string $aktionen = ''): string {
    return '<div class="titelzeile"><h1>'.e($titel).' <small>'.e($zahl).'</small></h1><div class="listen-aktionen">'.$aktionen.'</div></div>';
}

// $spalten: Schlüssel => ['Überschrift', 'CSS-Klasse']
//   Klassen: bild, kuerzel (Vorspalte), leise, tun (Aktionen rechts), neben (am Handy ausgeblendet)
// $zeilen:  je Zeile Schlüssel => fertiges HTML, dazu 'offen' => true für die gerade bearbeitete
function liste(array $spalten, array $zeilen, string $leer = 'Noch keine Einträge.'): string {
    if (!$zeilen) return '<p class="leise">'.e($leer).'</p>';
    $kopf = $rumpf = '';
    foreach ($spalten as [$titel, $klasse]) $kopf .= "<th class=\"$klasse\">".e($titel).'</th>';
    foreach ($zeilen as $z) {
        $rumpf .= '<tr'.(empty($z['offen']) ? '' : ' class="offen"').'>';
        foreach ($spalten as $k => [, $klasse]) $rumpf .= "<td class=\"$klasse\">".($z[$k] ?? '').'</td>';
        $rumpf .= '</tr>';
    }
    return "<table class=\"daten\"><thead><tr>$kopf</tr></thead><tbody>$rumpf</tbody></table>";
}
