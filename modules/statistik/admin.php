<?php
require_once __DIR__.'/statistik.php';
return [
    'titel' => 'Statistik',
    'darf' => fn(array $u) => $u['role'] === 'admin' || !empty(roles()[$u['role']]['pages']),
    'seite' => function (array $u, string $arg, bool $post): never {
        global $base;
        $wahl = [7 => '7 Tage', 30 => '30 Tage', 90 => '90 Tage', 365 => '12 Monate'];
        $z = (int)($_GET['zeitraum'] ?? 30); if (!isset($wahl[$z])) $z = 30;
        $tage = statistik_tage($z);
        $summe = ['aufrufe' => 0, 'besucher' => 0]; $listen = ['seiten' => [], 'herkunft' => [], 'geraete' => []]; $werte = [];
        foreach ($tage as $tag => $d) {
            $summe['aufrufe'] += $d['aufrufe']; $summe['besucher'] += $d['besucher'];
            foreach ($listen as $k => $_) foreach ($d[$k] ?? [] as $name => $n) $listen[$k][$name] = ($listen[$k][$name] ?? 0) + $n;
            $label = $z > 90 ? date('m/y', strtotime($tag)) : date('d.m.', strtotime($tag));
            $werte[$label][0] = ($werte[$label][0] ?? 0) + $d['aufrufe'];
            $werte[$label][1] = ($werte[$label][1] ?? 0) + $d['besucher'];
        }
        $heute = end($tage);
        $nav = '';
        foreach ($wahl as $k => $t) $nav .= '<a class="knopf"'.($k === $z ? ' aria-current="true"' : '').' href="'.$base.'admin/statistik?zeitraum='.$k.'">'.$t.'</a>';
        $zahl = fn($n, $t) => '<div class="zahl"><b>'.number_format($n, 0, ',', '.').'</b><span>'.$t.'</span></div>';
        $tabelle = function (string $titel, array $liste, callable $name) {
            arsort($liste);
            $z = '';
            foreach (array_slice($liste, 0, 15, true) as $k => $n) $z .= '<tr><td>'.e($name((string)$k)).'</td><td class="r">'.$n.'</td></tr>';
            return '<section class="block"><h2>'.$titel.'</h2><table class="tab">'.($z ?: '<tr><td class="leise">Noch keine Daten.</td></tr>').'</table></section>';
        };
        admin_page('Statistik', '<h1>Statistik</h1><div class="wahl">'.$nav.'</div><div class="zahlen">'
            .$zahl($summe['aufrufe'], 'Seitenaufrufe').$zahl($summe['besucher'], 'Besucher').$zahl($heute['aufrufe'], 'Aufrufe heute').$zahl($heute['besucher'], 'Besucher heute').'</div>'
            .'<div class="legende"><span><i></i>Aufrufe</span><span><i class="b"></i>Besucher</span></div>'.statistik_diagramm($werte)
            .'<div class="zweispaltig">'.$tabelle('Meistbesuchte Seiten', $listen['seiten'], fn($k) => $k === '' ? 'Startseite' : "/$k")
            .$tabelle('Herkunft', $listen['herkunft'], fn($k) => $k).$tabelle('Geräte', $listen['geraete'], fn($k) => $k).'</div>'
            .'<p class="hinweis">Ohne Cookies gezählt, IP-Adressen werden nicht gespeichert. Besucher werden je Tag gezählt: Wer an zwei Tagen kommt, zählt zweimal. Angemeldete Redakteure und erkannte Suchmaschinen zählen nicht.</p>', $u, 'statistik');
    },
];
