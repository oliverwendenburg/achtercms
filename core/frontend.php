<?php
// Öffentliche Seiten: Adresse auflösen und Daten bereitstellen. Das Aussehen steht in den Vorlagen (template.php).
function frontend_route(string $path): void {
    if (run_modules($path)) return;
    if (preg_match('~^artikel/\d+/\d+/\d+/([a-z0-9-]+)$~', $path, $m)) show('article', $m[1]);
    else show('page', $path === '' ? 'startseite' : $path);
}
// Ordner eines Moduls: zuerst modules/ der Website (für eigene und interne Module), sonst neben dem Kern
function module_dir(string $name): string {
    return is_dir($eigen = SITE."/modules/$name") ? $eigen : dirname(__DIR__)."/modules/$name";
}
// Fragt die Module der Reihe nach, ob sie die Adresse bedienen
function run_modules(string $path): bool {
    global $config;
    foreach ($config['modules'] ?? [] as $name) if (is_file($f = module_dir($name).'/module.php') && (require $f)($path)) return true;
    return false;
}
// Sichtbaren Eintrag zur Adresse ausgeben, sonst 404
function show(string $type, string $slug): void {
    foreach (items($type) as $meta) {
        if (($type === 'page' ? page_path($meta) : $meta['slug']) !== $slug || !visible($meta)) continue;
        $url = item_url($meta);
        if ($type === 'article' && !str_ends_with(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), $url)) {
            header("Location: $url", true, 301); exit;
        }
        render_item(item_get($meta['id'])); return;
    }
    if ($type === 'page' && $slug === 'startseite') { view('startseite', ['title' => 'Startseite', 'articles' => published()]); return; }
    http_response_code(404);
    view('fehler', ['title' => 'Seite nicht gefunden']);
}
// Auch für die Vorschau im Admin-Bereich
function render_item(array $item): void {
    if ($item['type'] === 'article') view('artikel', ['page' => $item]);
    elseif ($item['slug'] === 'startseite') view('startseite', ['page' => $item, 'articles' => published()]);
    elseif ($item['template'] === 'artikel' && run_modules('artikel')) return;
    // "Template: termine" in seite.txt wählt templates/termine.php, sonst gilt templates/seite.php
    else view(preg_match('/^[a-z0-9-]+$/', $item['template']) && theme_file("templates/$item[template].php") ? $item['template'] : 'seite', ['page' => $item]);
}
// Alle veröffentlichten Artikel
function published(): array { return array_filter(items('article'), fn($m) => $m['status'] === 'online'); }

// ---- Helfer für Vorlagen. $item ist überall ein Eintrag aus items() oder item_get(). ----

// Text der Seite als fertiges HTML, leer wenn nichts Sichtbares darin steht
function text(array $item): Html {
    $item = isset($item['html']) ? $item : item_get($item['id']);
    return html(empty($item['bloecke']) && trim(strip_tags(str_replace('&nbsp;', '', $item['html']), ['img', 'hr'])) === '' ? '' : body_html($item));
}
// Erster Absatz mit Text (Links und Fettschrift bleiben), sonst der Anfang des Textes
function first_paragraph(array $item): Html {
    global $base;
    $item = isset($item['html']) ? $item : item_get($item['id']);
    preg_match_all('~<p\b[^>]*>(.*?)</p>~s', preg_replace('~<img[^>]*>~', '', $item['html']), $m);
    foreach ($m[1] as $p) if (trim(html_entity_decode(strip_tags($p)), " \n\r\t\u{a0}") !== '') return html('<p>'.str_replace('href="media/', 'href="'.$base.'media/', interne_links($p)).'</p>');
    return html('<p>'.out(item_meta($item)['teaser']).'</p>');
}
// Die ersten n Wörter
function words(string $text, int $n): string {
    $w = preg_split('/\s+/u', trim($text));
    return implode(' ', array_slice($w, 0, $n)).(count($w) > $n ? ' …' : '');
}
// Datum mit deutschen Monatsnamen
function date_de(string $date, string $format = 'd. F Y'): string {
    $long = ['January' => 'Januar', 'February' => 'Februar', 'March' => 'März', 'May' => 'Mai', 'June' => 'Juni', 'July' => 'Juli', 'October' => 'Oktober', 'December' => 'Dezember'];
    return strtr(date($format, strtotime($date)), str_contains($format, 'M') ? ['Mar' => 'Mär', 'May' => 'Mai', 'Oct' => 'Okt', 'Dec' => 'Dez'] : $long);
}
// Adresse des ersten Galeriebilds oder null. Größe 400, 900, 1600 oder ein Zuschnitt aus CROPS, z. B. '1280x600'
function cover_url(array $item, int|string $size): ?string {
    if (is_string($size)) {   // Zuschnitt um den Fokuspunkt
        $img = (isset($item['images']) ? $item : item_get($item['id']))['images'][0] ?? null;
        return $img ? media_crop_url($item['id'], $img, $size) : null;
    }
    $file = $item['cover'] ?? $item['images'][0]['file'] ?? '';
    return $file === '' ? null : media_url($item['id'], $file, $size);
}
// Bild mit Unterschrift über die Vorlage "bild"
function figure(array $item, array $image, int $size = 900, string $class = ''): Html {
    return snippet('bild', ['src' => media_url($item['id'], $image['file'], $size), 'large' => media_url($item['id'], $image['file'], 1600), 'caption' => $image['caption'], 'class' => $class]);
}
// Weg von der obersten Ebene bis zur Seite. Artikel gehören zur Artikelübersicht.
function trail(?array $item): array {
    if (!$item) return [];
    $all = items('page'); $out = [$item]; $seen = [];
    $up = $all[$item['type'] === 'article' ? (archive_page()['id'] ?? '') : ($item['parent'] ?? '')] ?? null;
    while ($up && !isset($seen[$up['id']])) { $seen[$up['id']] = true; array_unshift($out, $up); $up = $all[$up['parent'] ?? ''] ?? null; }
    return $out;
}
// Seiten im Menü unterhalb von $parent: title, url, state (current, section oder link), children
function menu(string $parent = '', int $levels = 9): array {
    $trail = array_column(trail($GLOBALS['view']['page'] ?? null), 'id');
    $out = [];
    foreach (children($parent) as $m) {
        if ($m['status'] !== 'online' || empty($m['menu'])) continue;
        $out[] = menu_entry($m, $trail) + ['children' => $levels > 1 ? menu($m['id'], $levels - 1) : []];
    }
    return $out;
}
// Seiten der Fußzeile
function footer_menu(): array {
    $trail = array_column(trail($GLOBALS['view']['page'] ?? null), 'id');
    return array_map(fn($m) => menu_entry($m, $trail), array_values(array_filter(children(''), fn($m) => $m['status'] === 'online' && !empty($m['footer']))));
}
// Menüpunkt mit Zustand current, section oder link
function menu_entry(array $m, array $trail): array {
    return ['title' => $m['title'], 'url' => item_url($m), 'state' => end($trail) === $m['id'] ? 'current' : (in_array($m['id'], $trail, true) ? 'section' : 'link')];
}
// Liste in Seiten teilen (?seite=2)
function paging(array $list, int $per): array {
    $pages = max(1, (int)ceil(count($list) / $per));
    $page = min($pages, max(1, (int)(is_string($_GET['seite'] ?? null) ? $_GET['seite'] : 1)));
    return ['items' => array_slice($list, ($page - 1) * $per, $per), 'total' => count($list)] + pager($page, $pages);
}
// Links zum Blättern. $query: weitere Angaben, die erhalten bleiben; $param: Name der Seitenzahl in der Adresse
function pager(int $page, int $pages, array $query = [], string $param = 'seite'): array {
    $url = fn(int $n) => strtok($_SERVER['REQUEST_URI'], '?').(($q = http_build_query($query + ($n > 1 ? [$param => $n] : []))) ? "?$q" : '');
    $links = []; $last = 0;
    for ($n = 1; $n <= $pages; $n++) {
        if ($n !== 1 && $n !== $pages && abs($n - $page) > 2) continue;
        if ($n > $last + 1) $links[] = null;   // Lücke
        $links[] = ['number' => $n, 'url' => $url($n), 'current' => $n === $page]; $last = $n;
    }
    return ['page' => $page, 'pages' => $pages, 'links' => $links, 'prev' => $page > 1 ? $url($page - 1) : null, 'next' => $page < $pages ? $url($page + 1) : null];
}

// Links mit href="seite:<Id>" zeigen auf die heutige Adresse des Ziels. Fehlt es, ist es Entwurf oder
// nicht lesbar, bleibt nur der Text; dann erscheint weder Adresse noch Id.
function interne_links(string $html): string {
    if (!str_contains($html, 'href="seite:')) return $html;
    $html = preg_replace_callback('~<a\b[^>]*?\shref="seite:([^"]*)"[^>]*>(.*?)</a>~s', function ($m) {
        $ziel = alle()[$m[1]] ?? null;
        return $ziel && visible($ziel) && lesbar($ziel) ? '<a href="'.e(item_url($ziel)).'">'.$m[2].'</a>' : $m[2];
    }, $html);
    return preg_replace('~\shref="seite:[^"]*"~', '', $html);
}
// Ein Stück Editor-HTML für die Website aufbereiten: Bilder einsetzen, Links und Tabellen anpassen
function text_html(array $item, string $quelle): string {
    global $base;
    $images = array_column($item['images'], null, 'file');
    $html = preg_replace_callback('~<img[^>]*data-bild="([^"]+)"[^>]*>~', function ($m) use ($item, $images) {
        $img = $images[html_entity_decode($m[1])] ?? null;
        $align = preg_match('~class="(links|mitte|rechts)"~', $m[0], $c) ? " $c[1]" : '';
        return $img ? '</p>'.figure($item, $img, 900, "im-text$align").'<p>' : '';
    }, $quelle);
    // Seitenlinks wie "/kontakt/" gelten ab dem Ordner der Website, auch wenn sie nicht im Wurzelverzeichnis liegt
    if ($base !== '/') $html = preg_replace('~\shref="/(?!/|'.preg_quote(substr($base, 1), '~').')~', ' href="'.$base, $html);
    $html = interne_links($html);
    // Breite Tabellen bekommen einen Rahmen, der auf dem Handy seitlich rollt
    return str_replace(['<p></p>', 'src="media/', 'href="media/', '<table', '</table>'],
        ['', 'src="'.$base.'media/', 'href="'.$base.'media/', '<div class="tabelle"><table', '</table></div>'], $html);
}
// Inhalt einer Seite: die Blöcke, ohne gespeicherte Blöcke nur der Text
function body_html(array $item): string {
    if (!empty($item['bloecke'])) return bloecke_html($item);
    $html = text_html($item, $item['html']);
    if (!empty($item['distribute']) && funktion_an('seitengalerie')) {   // wie bisher: Bild 2, 3, … vor Absatz 2, 3, …
        $n = 0; $total = substr_count($html, '<p>');
        $html = preg_replace_callback('~<p>~', function () use (&$n, $total, $item) {
            $i = $n++; $img = $item['images'][$i] ?? null;
            return ($i >= 1 && $i < $total - 1 && $img ? figure($item, $img, 400, 'seite') : '').'<p>';
        }, $html);
    }
    return $html;
}
