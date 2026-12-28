<?php
// Zählt einen Seitenaufruf nach Ausgabe der Seite
function statistik_zaehlen(string $path): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || http_response_code() !== 200) return;
    if (isset($_COOKIE['achter']) || str_starts_with($path, 'admin') || str_ends_with($path, '.ics')) return;   // Redaktion zählt nicht mit
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300);
    if ($ua === '' || preg_match('~bot|crawl|spider|slurp|curl|wget|python|monitor|preview|headless|facebookexternalhit~i', $ua)) return;
    // Persönliche Einladungslinks dürfen nicht in der Statistik stehen
    $seite = str_starts_with($path, 'einladung/') ? 'einladung' : mb_substr($path, 0, 150);
    $host = strtolower((string)parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST));
    if ($host === strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0])) $host = '';
    locked(function () use ($seite, $ua, $host) {
        $tag = date('Y-m-d');
        $heute = data_dir('statistik').'/heute.json';
        $h = json_read($heute);
        // Jeden Tag ein neuer Zufallswert, der alte wird verworfen: Besucher lassen sich nicht über Tage verfolgen
        if (($h['tag'] ?? '') !== $tag) $h = ['tag' => $tag, 'salz' => bin2hex(random_bytes(16)), 'gesehen' => []];
        $wer = substr(hash('sha256', $h['salz'].'|'.($_SERVER['REMOTE_ADDR'] ?? '').'|'.$ua), 0, 20);
        $neu = !isset($h['gesehen'][$wer]);
        if ($neu) { $h['gesehen'][$wer] = 1; json_write($heute, $h); }
        $datei = data_dir('statistik').'/'.substr($tag, 0, 7).'.json';
        $m = json_read($datei);
        $d = $m[$tag] ?? ['aufrufe' => 0, 'besucher' => 0, 'seiten' => [], 'herkunft' => [], 'geraete' => []];
        $d['aufrufe']++;
        $d['seiten'][$seite] = ($d['seiten'][$seite] ?? 0) + 1;
        if ($neu) {
            $d['besucher']++;
            $g = preg_match('~iPad|Tablet~i', $ua) ? 'Tablet' : (preg_match('~Mobi|Android|iPhone~i', $ua) ? 'Handy' : 'Rechner');
            $d['geraete'][$g] = ($d['geraete'][$g] ?? 0) + 1;
            if ($host !== '' && preg_match('~^[a-z0-9.-]{1,80}$~', $host) && count($d['herkunft']) < 200) $d['herkunft'][$host] = ($d['herkunft'][$host] ?? 0) + 1;
        }
        $m[$tag] = $d;
        json_write($datei, $m);
    });
}
// Tageswerte der letzten $tage Tage, älteste zuerst, Lücken mit Nullen
function statistik_tage(int $tage): array {
    $monate = []; $out = [];
    for ($n = $tage - 1; $n >= 0; $n--) {
        $tag = date('Y-m-d', strtotime("-$n day")); $mon = substr($tag, 0, 7);
        $monate[$mon] ??= json_read(data_dir('statistik')."/$mon.json");
        $out[$tag] = $monate[$mon][$tag] ?? ['aufrufe' => 0, 'besucher' => 0, 'seiten' => [], 'herkunft' => [], 'geraete' => []];
    }
    return $out;
}
// Säulendiagramm als SVG: $werte = [Beschriftung => [Aufrufe, Besucher]]
function statistik_diagramm(array $werte): string {
    $max = max(1, ...array_map(fn($w) => $w[0], array_values($werte)));
    $stufe = 10 ** (int)floor(log10($max)); $max = (int)(ceil($max / $stufe) * $stufe);
    $b = 760 / max(1, count($werte));
    $svg = '<svg class="diagramm" viewBox="0 0 800 240" role="img" aria-label="Aufrufe und Besucher">';
    foreach ([0, .5, 1] as $f) { $y = 210 - 195 * $f; $svg .= "<line x1=\"36\" x2=\"800\" y1=\"$y\" y2=\"$y\"/><text x=\"30\" y=\"".($y + 4).'" text-anchor="end">'.round($max * $f).'</text>'; }
    $i = 0; $jede = max(1, (int)ceil(count($werte) / 8));
    foreach ($werte as $label => [$a, $u]) {
        $x = 38 + $i * $b; $ha = 195 * $a / $max; $hu = 195 * $u / $max;
        $svg .= '<g><title>'.e("$label: $a Aufrufe, $u Besucher").'</title>'
            .sprintf('<rect class="a" x="%.1F" y="%.1F" width="%.1F" height="%.1F"/>', $x, 210 - $ha, $b * .8, $ha)
            .sprintf('<rect class="b" x="%.1F" y="%.1F" width="%.1F" height="%.1F"/>', $x + $b * .2, 210 - $hu, $b * .4, $hu).'</g>';
        if ($i % $jede === 0) $svg .= sprintf('<text x="%.1F" y="228">%s</text>', $x, e((string)$label));
        $i++;
    }
    return $svg.'</svg>';
}
