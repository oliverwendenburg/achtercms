<?php
// Seitenbaum im Backend: Bereiche, neue Seiten, Verschieben

// Bereich einer Seite: menu, footer oder none
function area(array $m): string { return !empty($m['menu']) ? 'menu' : (!empty($m['footer']) ? 'footer' : 'none'); }
const AREAS = ['menu' => 'Hauptmenü', 'footer' => 'Fußzeile', 'none' => 'Nicht verlinkt'];
// Die Bereiche der Seitenleiste lassen sich auf- und zuklappen; wie sie anfangs stehen, legen die Einstellungen fest
const KLAPPEN = ['menu' => 'Hauptmenü', 'footer' => 'Fußzeile', 'none' => 'Nicht verlinkt', 'module' => 'Module', 'verwaltung' => 'Verwaltung'];
const KLAPP_MODI = ['offen' => 'aufgeklappt', 'zu' => 'zugeklappt', 'bearbeiten' => 'nur beim Bearbeiten einer Seite daraus aufgeklappt'];
function klappe_modus(string $key): string {
    global $config;
    $m = (json_read(data_dir().'/einstellungen.json')['seitenleiste'] ?? [])[$key] ?? $config['seitenleiste'][$key] ?? 'offen';
    return isset(KLAPP_MODI[$m]) ? $m : 'offen';
}
function klappe_knopf(string $key, string $titel, bool $offen): string {
    return '<button type="button" class="klappe" data-klappe="'.$key.'" aria-expanded="'.($offen ? 'true' : 'false').'">'.$titel.'</button>';
}
// Die Seite auf oberster Ebene, unter der eine Seite liegt
function oberste(string $id): array {
    $all = alle(); $m = $all[$id];
    for ($n = 0; ($m['parent'] ?? '') !== '' && isset($all[$m['parent']]) && $n < 20; $n++) $m = $all[$m['parent']];
    return $m;
}
// Seitenbaum in den drei Bereichen
function admin_areas(string $active): string {
    $out = '';
    foreach (AREAS as $key => $label) {
        $nodes = '';
        foreach (children('') as $m) if (area($m) === $key) $nodes .= admin_node($m, $active, 0);
        // offen nach Voreinstellung; "bearbeiten": nur der Bereich der Seite, die gerade bearbeitet wird
        $modus = klappe_modus($key);
        $hier = isset(alle()[$active]) && area(oberste($active)) === $key;
        $zu = $modus === 'zu' || ($modus === 'bearbeiten' && !$hier);
        $out .= '<ul'.($zu ? ' class="zu"' : '').'><li class="bereich" data-area="'.$key.'"><div class="zeile">'.klappe_knopf($key, $label, !$zu).'</div></li>'.$nodes.'</ul>';
    }
    return $out;
}
// Ein Knoten des Seitenbaums samt Unterseiten
function admin_node(array $m, string $active, int $depth): string {
    global $base;
    $list = ($m['template'] ?? '') === 'artikel';
    $sub = '';
    if ($depth < 8) foreach (children($m['id']) as $c) $sub .= admin_node($c, $active, $depth + 1);
    $current = $active === $m['id'] || ($list && $active === 'artikel');
    $u = wer();
    $titel = e($m['title'] ?: 'Ohne Titel');
    return '<li data-id="'.e($m['id']).'"><div class="zeile">'.(darf($u, 'verschieben', $m) ? '<span class="griff" title="Ziehen zum Verschieben">⠿</span>' : '')
        .(can_edit($u, $m) ? '<a'.($current ? ' aria-current="page"' : '').' href="'.$base.($list ? artikel_liste_url() : 'admin/edit/'.e($m['id'])).'">'.$titel.'</a>' : '<span class="leise">'.$titel.'</span>')
        .($list ? '<em class="marker typ">Artikel</em>' : ($m['status'] !== 'online' ? '<em class="marker">Entwurf</em>' : ($depth && empty($m['menu']) ? '<em class="marker aus">versteckt</em>' : '')))
        .($list || !darf($u, 'anlegen', ['type' => 'page', 'parent' => $m['id']]) ? '' : '<form method="post" action="'.$base.'admin/neu-seite">'.csrf_field().'<button name="parent" value="'.e($m['id']).'" title="Unterseite anlegen">＋</button></form>')
        .'</div>'.($sub ? "<ul>$sub</ul>" : '').'</li>';
}
// Neue Seite, optional unter einer Elternseite
function admin_new_page(array $u): never {
    $parent = (string)($_POST['parent'] ?? '');
    if (!isset(items('page')[$parent]) || $parent === (archive_page()['id'] ?? '')) $parent = '';
    nur_wenn(darf($u, 'anlegen', ['type' => 'page', 'parent' => $parent]));
    new_item($u, 'page', ['parent' => $parent, 'order' => max([0, ...array_column(kinder_alle($parent), 'order')]) + 1, 'menu' => true]);
}
// Verschieben im Baum: vor, nach oder in eine andere Seite, oder in einen Bereich
function admin_move(array $u): never {
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    locked(function () use ($u, $in) {
        $all = items('page');
        $id = (string)($in['id'] ?? ''); $to = (string)($in['target'] ?? ''); $pos = (string)($in['pos'] ?? ''); $area = (string)($in['area'] ?? '');
        if (!isset($all[$id])) json_out(['error' => 'Ungültig'], 400);
        if (isset(AREAS[$area])) { $parent = ''; $to = ''; }
        else {
            if (!isset($all[$to]) || $id === $to || !in_array($pos, ['before', 'after', 'inside'], true)) json_out(['error' => 'Ungültig'], 400);
            if ($pos === 'inside' && ($all[$to]['template'] ?? '') === 'artikel') json_out(['error' => 'Unter der Artikelübersicht können keine Seiten liegen.'], 400);
            $parent = $pos === 'inside' ? $to : ($all[$to]['parent'] ?? '');
            $area = $parent === '' ? area($all[$to]) : '';
        }
        for ($x = $parent, $n = 0; $x !== '' && $n < 50; $x = $all[$x]['parent'] ?? '', $n++)
            if ($x === $id) json_out(['error' => 'Eine Seite kann nicht unter sich selbst liegen.'], 400);
        nur_wenn(darf($u, 'verschieben', $all[$id]) && ($parent === ($all[$id]['parent'] ?? '') || darf($u, 'anlegen', ['type' => 'page', 'parent' => $parent])));
        $bisher = item_get($id); $vorher = adressen($id);
        $ids = array_values(array_diff(array_keys(kinder_alle($parent)), [$id]));
        $at = $to === '' || $pos === 'inside' ? count($ids) : array_search($to, $ids, true) + ($pos === 'after' ? 1 : 0);
        array_splice($ids, $at, 0, [$id]);
        foreach ($ids as $order => $pid) {
            $page = item_get($pid);
            if ($pid === $id) {
                $moved = ($page['parent'] ?? '') !== $parent;
                $page['parent'] = $parent;
                if ($area !== '') { $page['menu'] = $area === 'menu'; $page['footer'] = $area === 'footer'; }
                elseif ($moved) { $page['menu'] = true; $page['footer'] = false; }
                if ($moved && $page['template'] !== 'artikel') $page['slug'] = unique_slug($page['slug'], $page);
                $page['version']++;
            }
            $page['order'] = $order + 1;
            item_put($page);
        }
        melden('verschoben', $id, $bisher, item_get($id), $vorher);
        json_out(['ok' => true]);
    });
    exit;
}
// Auswahlliste möglicher Elternseiten
function page_options(string $self, string $selected, string $parent = '', int $depth = 0): string {
    if ($depth > 8) return '';
    $out = '';
    foreach (children($parent) as $m) {
        if ($m['id'] === $self || ($m['template'] ?? '') === 'artikel') continue;   // samt Unterseiten auslassen
        $out .= '<option value="'.e($m['id']).'"'.($m['id'] === $selected ? ' selected' : '').'>'.str_repeat('— ', $depth).e($m['title']).'</option>'
            .page_options($self, $selected, $m['id'], $depth + 1);
    }
    return $out;
}
