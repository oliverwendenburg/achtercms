<?php
// Einrichtung, Konten und Einstellungen samt Logo der Website

// Logo der Website: liegt als data/logo.<Endung>, ohne eigenes gilt das Zeichen des CMS
const LOGO_TYPEN = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp'];
// Pfad des hochgeladenen Logos oder null
function logo_file(): ?string {
    foreach (array_keys(LOGO_TYPEN) as $x) if (is_file($f = data_dir()."/logo.$x")) return $f;
    return null;
}
// Adresse des Logos, ersatzweise das Zeichen des CMS
function logo_url(): string { global $base; $f = logo_file(); return $f ? $base.'logo?v='.filemtime($f) : $base.'icon.svg?v=3'; }
// Liefert das Logo aus, ohne Skripte darin auszuführen
function logo_serve(): never {
    $f = logo_file() ?? not_found();
    header('Content-Type: '.LOGO_TYPEN[pathinfo($f, PATHINFO_EXTENSION)]);
    // Ein SVG kann Skripte enthalten: beim direkten Aufruf darf nichts davon laufen
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: max-age=86400');
    readfile($f); exit;
}
// Speichert das hochgeladene Logo; Rückgabe ist die Fehlermeldung oder ''
function logo_save(array $f): string {
    if (($f['error'] ?? 1) !== UPLOAD_ERR_OK) return 'Bitte eine Datei auswählen.';
    if ($f['size'] > 1_048_576) return 'Die Datei ist größer als 1 MB.';
    $typ = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][@getimagesize($f['tmp_name'])[2] ?? 0] ?? '';
    if ($typ === '' && preg_match('/\.svg$/i', $f['name']) && str_contains((string)file_get_contents($f['tmp_name']), '<svg')) $typ = 'svg';
    if ($typ === '') return 'Erlaubt sind SVG, PNG, JPG, GIF und WebP.';
    $alt = logo_file(); $neu = data_dir()."/logo.$typ";
    if (!move_uploaded_file($f['tmp_name'], $neu)) return 'Die Datei konnte nicht gespeichert werden.';
    if ($alt && $alt !== $neu) unlink($alt);
    return '';
}
// Seite "Einstellungen" (Logo)
function admin_settings(array $u, bool $post): never {
    global $base;
    $error = '';
    if ($post) {
        if (isset($_POST['funktionen'])) {
            $datei = data_dir().'/einstellungen.json';
            json_write($datei, ['artikel' => !empty($_POST['artikel']), 'seitengalerie' => !empty($_POST['seitengalerie'])] + json_read($datei));
            redirect('admin/einstellungen');
        }
        if (isset($_POST['seitenleiste'])) {
            $datei = data_dir().'/einstellungen.json';
            $wahl = array_intersect_key(array_filter((array)$_POST['seitenleiste'], fn($m) => is_string($m) && isset(KLAPP_MODI[$m])), KLAPPEN);
            json_write($datei, ['seitenleiste' => $wahl] + json_read($datei));
            redirect('admin/einstellungen');
        }
        if (isset($_POST['entfernen'])) { if ($f = logo_file()) unlink($f); }
        else $error = logo_save($_FILES['logo'] ?? []);
        if ($error === '') redirect('admin/einstellungen');
    }
    $klappen = '';
    foreach (KLAPPEN as $key => $titel) {
        $modi = isset(AREAS[$key]) ? KLAPP_MODI : array_diff_key(KLAPP_MODI, ['bearbeiten' => 1]);
        $klappen .= '<label>'.$titel.'<select name="seitenleiste['.$key.']">';
        foreach ($modi as $m => $text) $klappen .= '<option value="'.$m.'"'.(klappe_modus($key) === $m ? ' selected' : '').'>'.$text.'</option>';
        $klappen .= '</select></label>';
    }
    admin_page('Einstellungen', liste_kopf('Einstellungen', '')
        .($error ? '<p class="hinweis fehler">'.e($error).'</p>' : '')
        .'<form class="karte konto" method="post" enctype="multipart/form-data" action="'.$base.'admin/einstellungen">'.csrf_field().'<h2>Logo</h2>'
        .'<p class="leise">Erscheint auf der Anmeldeseite. SVG, PNG, JPG, GIF oder WebP, höchstens 1 MB.</p>'
        .'<img class="logo-probe" src="'.e(logo_url()).'" alt="Aktuelles Logo">'
        .'<label>Neue Datei<input type="file" name="logo" accept=".svg,.png,.jpg,.jpeg,.gif,.webp"></label>'
        .'<div class="knoepfe"><button class="haupt">Speichern</button>'.(logo_file() ? '<button name="entfernen" value="1">Logo entfernen</button>' : '').'</div></form>'
        .'<form class="karte konto" method="post" action="'.$base.'admin/einstellungen">'.csrf_field().'<h2>Funktionen</h2>'
        .'<label class="haken"><input type="checkbox" name="artikel"'.(artikel_an() ? ' checked' : '').'> Artikel verwenden</label>'
        .'<p class="leise">Ohne Artikel zeigt das Backend statt der Artikelliste die Struktur aller Seiten. Vorhandene Artikel bleiben gespeichert, sind aber nicht mehr zu sehen.</p>'
        .'<label class="haken"><input type="checkbox" name="seitengalerie"'.(funktion_an('seitengalerie') ? ' checked' : '').'> Seitengalerie verwenden</label>'
        .'<p class="leise">Die Seitengalerie zeigt unter jeder Seite die Bilder, die sonst nirgends stehen. Ohne sie erscheinen nur Bilder, die im Text oder in einem Block eingesetzt sind.</p>'
        .'<div class="knoepfe"><button class="haupt" name="funktionen" value="1">Speichern</button></div></form>'
        .'<form class="karte konto" method="post" action="'.$base.'admin/einstellungen">'.csrf_field().'<h2>Seitenleiste</h2>'
        .'<p class="leise">Wie die Bereiche beim Öffnen stehen. Ein Klick auf die Überschrift klappt sie auf oder zu.</p>'.$klappen
        .'<div class="knoepfe"><button class="haupt">Speichern</button></div></form>', $u, 'einstellungen');
}
// Ersteinrichtung nur vom eigenen Rechner, sonst könnte sich jeder zum Admin machen.
function admin_setup(bool $post): never {
    global $base;
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) || isset($_SERVER['HTTP_X_FORWARDED_FOR']) || isset($_SERVER['HTTP_FORWARDED']) || isset($_SERVER['HTTP_X_REAL_IP']))
        admin_page('Einrichtung', '<p>Noch kein Konto. Die Ersteinrichtung geht nur lokal; danach data/users.php hochladen.</p>');
    $msg = '';
    if ($post) {
        csrf_check();
        $name = trim((string)($_POST['name'] ?? '')); $pass = (string)($_POST['pass'] ?? '');
        $name = strtolower($name);
        if (filter_var($name, FILTER_VALIDATE_EMAIL) && strlen($pass) >= 10) {
            users_save([$name => ['role' => 'admin', 'hash' => password_hash($pass, PASSWORD_DEFAULT)]]);
            session_login($name); redirect('admin/');
        }
        $msg = 'Bitte eine gültige E-Mail-Adresse und ein Passwort mit mindestens 10 Zeichen eingeben.';
    }
    admin_page('Einrichtung', '<form class="karte schmal anmeldung" method="post" action="'.$base.'admin/">'.gast_kopf().'<h2>Admin-Konto anlegen</h2>'
        .($msg ? '<p class="fehler">'.e($msg).'</p>' : '').csrf_field().field('E-Mail', 'name', 'email', 'autocomplete="username" autocapitalize="none"')
        .field('Passwort', 'pass', 'password', 'autocomplete="new-password"').'<button class="haupt">Anlegen</button></form>');
}
// Konten und Rechte verwalten
function admin_users(array $u, bool $post): never {
    global $base;
    $all = users(); $msg = ''; $error = '';
    $open = (string)($_GET['konto'] ?? '');   // Name eines Kontos oder "+" für ein neues
    if ($post) {
        if (isset($_POST['rechte'])) {
            json_write(data_dir().'/roles.json', ['redakteur' => ['edit' => ($_POST['edit'] ?? '') === 'own' ? 'own' : 'all', 'pages' => !empty($_POST['pages'])]]);
            $msg = 'Rechte gespeichert.';
        } elseif (isset($_POST['remove'])) {
            $n = (string)$_POST['remove'];
            if ($n !== $u['name'] && isset($all[$n])) { unset($all[$n]); users_save($all); $msg = "Konto „{$n}“ gelöscht."; }
            $open = '';
        } elseif (isset($_POST['konto'])) {
            $old = (string)$_POST['konto']; $new = $old === '+';
            $name = $new ? strtolower(trim((string)($_POST['name'] ?? ''))) : $old; $pass = (string)($_POST['pass'] ?? '');
            $role = ($_POST['role'] ?? '') === 'admin' || $name === $u['name'] ? 'admin' : 'redakteur';
            if ($new && !filter_var($name, FILTER_VALIDATE_EMAIL)) $error = 'Bitte eine gültige E-Mail-Adresse eingeben.';
            elseif ($new && isset($all[$name])) $error = 'Zu dieser E-Mail gibt es schon ein Konto.';
            elseif (!$new && !isset($all[$name])) $error = 'Dieses Konto gibt es nicht mehr.';
            elseif (($new || $pass !== '') && strlen($pass) < 10) $error = 'Das Passwort braucht mindestens 10 Zeichen.';
            else {
                $all[$name] = ['role' => $role] + ($pass !== '' ? ['hash' => password_hash($pass, PASSWORD_DEFAULT)] : []) + ($all[$name] ?? []);
                if (!empty($_POST['wechsel']) && $name !== $u['name']) $all[$name]['wechsel'] = true;
                else unset($all[$name]['wechsel']);
                users_save($all); $msg = "Konto „{$name}“ gespeichert."; $open = '';
                if ($name === $u['name']) session_login($name);
            }
        }
    }
    $r = roles()['redakteur'];
    $rights = (artikel_an() ? 'Artikel: '.($r['edit'] === 'own' ? 'nur eigene' : 'alle').' · ' : '').'Seiten: '.($r['pages'] ? 'ja' : 'nein');
    uksort($all, 'strnatcasecmp');
    $rows = [];
    foreach ($all as $n => $x) {
        $n = (string)$n; $admin = $x['role'] === 'admin'; $self = $n === $u['name'];
        $link = e($base.'admin/benutzer?konto='.rawurlencode($n));
        $rows[] = [
            'offen' => $open === $n,
            'kuerzel' => '<span>'.e(strtoupper(substr($n, 0, 1))).'</span>',
            'name' => '<a href="'.$link.'">'.e($n).'</a>'.($self ? ' <small class="leise">(du)</small>' : ''),
            'rolle' => '<em class="rolle '.($admin ? 'admin' : '').'">'.($admin ? 'Admin' : 'Redakteur').'</em>',
            'darf' => $admin ? 'alles, auch Benutzer' : $rights,
            'tun' => '<a class="knopf klein" href="'.$link.'">Bearbeiten</a>'
                .($self ? '' : '<form method="post" action="'.$base.'admin/benutzer" data-confirm="Konto „'.e($n).'“ löschen?">'.csrf_field().'<button class="gefahr klein" name="remove" value="'.e($n).'">Löschen</button></form>'),
        ];
    }
    $form = '';
    if ($open === '+' || isset($all[$open])) {
        $new = $open === '+'; $role = $new ? 'redakteur' : $all[$open]['role'];
        $form = '<form class="karte konto" method="post" action="'.$base.'admin/benutzer'.($new ? '?konto=%2B' : '?konto='.rawurlencode($open)).'">'.csrf_field()
            .'<input type="hidden" name="konto" value="'.e($open).'"><h2>'.($new ? 'Neues Konto' : 'Konto „'.e($open).'“').'</h2>'
            .($new ? field('E-Mail', 'name', 'email', 'autocapitalize="none" autocomplete="off"') : '')
            .'<label>'.($new ? 'Passwort (mindestens 10 Zeichen)' : 'Neues Passwort (leer = unverändert)').'<input type="password" name="pass" minlength="10" autocomplete="new-password"'.($new ? ' required' : '').'></label>'
            .($open === $u['name'] ? '' : '<label>Rolle<select name="role"><option value="redakteur">Redakteur</option><option value="admin"'.($role === 'admin' ? ' selected' : '').'>Admin</option></select></label>')
            .($open === $u['name'] ? '' : '<label class="haken"><input type="checkbox" name="wechsel" value="1"'.($new || !empty($all[$open]['wechsel']) ? ' checked' : '').'> Muss beim nächsten Anmelden ein neues Passwort wählen</label>')
            .'<div class="knoepfe"><button class="haupt">Speichern</button><a class="knopf" href="'.$base.'admin/benutzer">Abbrechen</a></div></form>';
    }
    admin_page('Benutzer', liste_kopf('Benutzer', count($all).' '.(count($all) === 1 ? 'Konto' : 'Konten'), '<a class="knopf haupt" href="'.$base.'admin/benutzer?konto=%2B">＋ Neues Konto</a>')
        .($msg ? '<p class="hinweis">'.e($msg).'</p>' : '').($error ? '<p class="hinweis fehler">'.e($error).'</p>' : '').$form
        .liste(['kuerzel' => ['', 'kuerzel neben'], 'name' => ['E-Mail', ''], 'rolle' => ['Rolle', ''], 'darf' => ['Darf', 'leise neben'], 'tun' => ['', 'tun']], $rows)
        .'<div class="zweier"><form class="karte" method="post" action="'.$base.'admin/benutzer">'.csrf_field().'<h2>Rechte der Redakteure</h2>'
        .(artikel_an() ? '<label>Artikel bearbeiten<select name="edit"><option value="all">alle</option><option value="own"'.($r['edit'] === 'own' ? ' selected' : '').'>nur eigene</option></select></label>'
            : '<input type="hidden" name="edit" value="'.e($r['edit']).'">')
        .'<label class="haken"><input type="checkbox" name="pages"'.($r['pages'] ? ' checked' : '').'> Seiten anlegen und ändern</label><button class="haupt" name="rechte" value="1">Rechte speichern</button></form>'
        .'<form class="karte" method="post" action="'.$base.'admin/index">'.csrf_field().'<h2>Inhaltsordner</h2><p class="leise">Nötig, wenn Ordner in content/ von Hand geändert wurden.</p><button>Index neu aufbauen</button></form></div>', $u, 'benutzer');
}
