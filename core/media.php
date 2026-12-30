<?php
// Originale liegen beim Eintrag in content/, verkleinerte Fassungen in data/cache/.
// Die Adressen media/… gibt es nur nach außen; jedes Bild läuft durch media_serve().
function image_resize(string $src, string $dst, int $max): bool {
    $info = @getimagesize($src);
    if (!$info || $info[0] * $info[1] > 50_000_000) return false;
    $img = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($src), IMAGETYPE_PNG => @imagecreatefrompng($src),
        IMAGETYPE_GIF => @imagecreatefromgif($src), IMAGETYPE_WEBP => @imagecreatefromwebp($src), default => false,
    };
    if (!$img) return false;
    $turn = [3 => 180, 6 => -90, 8 => 90][$info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (@exif_read_data($src)['Orientation'] ?? 1) : 1] ?? 0;
    if ($turn) $img = imagerotate($img, $turn, 0);
    [$w, $h] = [imagesx($img), imagesy($img)];
    $f = min(1, $max / max($w, $h));
    $new = imagecreatetruecolor(max(1, (int)($w * $f)), max(1, (int)($h * $f)));
    imagefill($new, 0, 0, imagecolorallocate($new, 255, 255, 255));
    imagecopyresampled($new, $img, 0, 0, 0, 0, imagesx($new), imagesy($new), $w, $h);
    return str_ends_with(strtolower($dst), '.png') ? imagepng($new, $dst) : imagejpeg($new, $dst, 92);
}
// Zuschnitte für Themes. Der Fokuspunkt (Prozent "x y") bleibt möglichst in der Mitte.
const CROPS = ['400x267', '900x600', '400x400', '1600x600', '1280x600', '600x450'];
// Zuschnitt um den Fokuspunkt erzeugen
function image_crop(string $src, string $dst, int $w, int $h, int $fx, int $fy): bool {
    $img = @imagecreatefromstring((string)file_get_contents($src));
    if (!$img) return false;
    [$iw, $ih] = [imagesx($img), imagesy($img)];
    $cw = min($iw, (int)round($ih * $w / $h)); $ch = min($ih, (int)round($iw * $h / $w));
    $x = max(0, min($iw - $cw, (int)round($iw * $fx / 100 - $cw / 2)));
    $y = max(0, min($ih - $ch, (int)round($ih * $fy / 100 - $ch / 2)));
    $f = min(1, $w / $cw);
    $new = imagecreatetruecolor(max(1, (int)round($cw * $f)), max(1, (int)round($ch * $f)));
    imagefill($new, 0, 0, imagecolorallocate($new, 255, 255, 255));
    imagecopyresampled($new, $img, 0, 0, $x, $y, imagesx($new), imagesy($new), $cw, $ch);
    return str_ends_with(strtolower($dst), '.png') ? imagepng($new, $dst) : imagejpeg($new, $dst, 92);
}
// $img ist ein Eintrag aus $item['images']
function media_crop_url(string $id, array $img, string $size): string {
    global $base;
    return $base."media/$id/_$size/".rawurlencode($img['file']).(($img['focus'] ?? '') !== '' ? '?f='.str_replace(' ', '-', $img['focus']) : '');
}
// media/<id>/name.jpg oder media/<id>/_900/name.jpg
function media_serve(string $path): never {
    if (preg_match('~^media/([a-z0-9-]+)/([^/]+\.(?:'.implode('|', array_keys(DATEITYPEN)).'))$~i', $path, $m)) {
        if (in_array($m[2], ['seite.txt', 'artikel.txt'], true) || preg_match('/\.[a-z0-9]{3,4}\.txt$/i', $m[2])) not_found();
        media_datei($m[1], $m[2]);
    }
    if (!preg_match('~^media/([a-z0-9-]+)/(?:_(400|900|1600|'.implode('|', CROPS).')/)?([^/]+\.(?:jpe?g|png|gif|webp))$~i', $path, $m)) not_found();
    $item = items()[$m[1]] ?? null;
    $src = $item ? content_dir($item['dir'])."/$m[3]" : '';
    if (!is_file($src)) not_found();
    // Bilder von Entwürfen nur für Angemeldete
    $public = visible($item) && datei_verwendet(item_read($item['dir']), $m[3]);
    if (!$public && !(($u = user()) && can_edit($u, $item))) not_found();
    $cache = data_dir()."/cache/$m[1]/_$m[2]";
    $out = $src;
    if (str_contains($m[2], 'x')) {
        $meta = fields_read("$src.txt");
        [$fx, $fy] = array_map('intval', explode(' ', ($meta['focus'] ?? '') ?: '50 50')) + [50, 50];
        $dir = $cache; if (!is_dir($dir)) mkdir($dir, 0775, true);
        $out = "$dir/$fx-$fy-$m[3]";
        [$w, $h] = array_map('intval', explode('x', $m[2]));
        if ((!is_file($out) || filemtime($out) < filemtime($src)) && !image_crop($src, $out, $w, $h, $fx, $fy)) $out = $src;
    } elseif ($m[2] !== '') {
        $dir = $cache; if (!is_dir($dir)) mkdir($dir, 0775, true);
        $out = "$dir/$m[3]";
        if ((!is_file($out) || filemtime($out) < filemtime($src)) && !image_resize($src, $out, (int)$m[2])) $out = $src;
    }
    header('Content-Type: '.(getimagesize($out)['mime'] ?? 'image/jpeg'));
    header('Cache-Control: '.($public && !geschlossen() ? 'max-age=86400' : 'private, no-store'));
    readfile($out); exit;
}
// Andere Dateien liegen wie Bilder beim Eintrag. Öffentlich sind sie nur, wenn Text oder Blöcke sie verwenden.
function media_datei(string $id, string $file): never {
    $item = items()[$id] ?? null;
    $src = $item ? content_dir($item['dir'])."/$file" : '';
    if (!is_file($src)) not_found();
    $public = visible($item) && datei_verwendet(item_read($item['dir']), $file);
    if (!$public && !(($u = user()) && can_edit($u, $item))) not_found();
    datei_senden($src, $public && !geschlossen());
}
// Adresse einer verkleinerten Fassung
function media_url(string $id, string $file, int $size): string {
    global $base; return $base."media/$id/_$size/".rawurlencode($file);
}
// Größte Datei, die der Server annimmt (php.ini)
function upload_limit(): int {
    $bytes = fn(string $v) => (int)$v * (['K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper(substr($v, -1))] ?? 1);
    return min($bytes(ini_get('upload_max_filesize') ?: '2M'), $bytes(ini_get('post_max_size') ?: '8M') ?: PHP_INT_MAX);
}
// Größte Datei insgesamt. Über der PHP-Grenze lädt der Browser in Stücken (config.php: 'max_upload' in MB).
function upload_max(): int { global $config; return (int)($config['max_upload'] ?? 500) * 1048576; }
// Nimmt ein Stück einer großen Datei an und hängt es an. Fertig: Dateiname in 'file', sonst bisher angekommene Bytes.
function media_teil(string $id, array $f, string $token, int $offset, int $total, string $name): array {
    if (!preg_match('/^[a-f0-9]{32}$/', $token) || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) return ['error' => 'Übertragung fehlgeschlagen.'];
    if ($total < 1 || $total > upload_max()) return ['error' => 'Die Datei ist größer als '.groesse(upload_max()).'.'];
    $dir = SITE.'/data/uploads'; if (!is_dir($dir)) mkdir($dir, 0775, true);
    $teil = "$dir/$id-$token.part";
    if ($offset === 0) {
        foreach (glob("$dir/*.part") ?: [] as $alt) if (filemtime($alt) < time() - 86400) @unlink($alt);   // Abgebrochenes aufräumen
        if ((@disk_free_space($dir) ?: PHP_INT_MAX) < $total * 2) return ['error' => 'Auf dem Server ist zu wenig Platz.'];
    }
    clearstatcache();
    $da = is_file($teil) ? filesize($teil) : 0;
    if ($offset !== $da) return ['offset' => $da];   // nach einem Abbruch an der richtigen Stelle weitermachen
    if ($da + $f['size'] > $total) return ['error' => 'Übertragung fehlerhaft.'];
    $ein = fopen($f['tmp_name'], 'rb'); $aus = fopen($teil, 'ab');
    $geschrieben = stream_copy_to_stream($ein, $aus); fclose($ein); fclose($aus);
    if ($geschrieben !== $f['size']) { @unlink($teil); return ['error' => 'Speichern fehlgeschlagen, vermutlich ist kein Platz mehr.']; }
    if ($da + $geschrieben < $total) return ['offset' => $da + $geschrieben];
    $file = media_upload($id, ['error' => UPLOAD_ERR_OK, 'name' => $name, 'tmp_name' => $teil]);
    @unlink($teil);
    return $file ? ['file' => $file] : ['error' => 'Diese Datei wird nicht angenommen: Format nicht erlaubt oder Inhalt passt nicht zur Endung.'];
}
// Bilder werden neu kodiert (keine versteckten Inhalte, kein GPS), andere Dateien nach Endung und Inhalt geprüft.
function media_upload(string $id, array $f): ?string {
    if (($f['error'] ?? 1) !== UPLOAD_ERR_OK) return null;
    $endung = datei_endung($f['name']);
    $datei = isset(DATEITYPEN[$endung]);
    if ($datei && !datei_pruefen($f['tmp_name'], $endung)) return null;
    $type = $datei ? 0 : (@getimagesize($f['tmp_name'])[2] ?? 0);
    if (!$datei && !in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) return null;
    $name = slugify(pathinfo($f['name'], PATHINFO_FILENAME));
    if ($name === 'seite' || $name === 'artikel') $name .= '-datei';
    $ext = '.'.($datei ? $endung : ($type === IMAGETYPE_PNG ? 'png' : 'jpg'));
    $dir = content_dir(alle()[$id]['dir']);
    for ($n = 1, $file = $name.$ext; is_file("$dir/$file"); $n++) $file = "$name-$n$ext";
    if (!$datei) return image_resize($f['tmp_name'], "$dir/$file", 4096) ? $file : null;
    // zusammengesetzte Dateien kommen nicht direkt von PHP und werden verschoben
    if (!(is_uploaded_file($f['tmp_name']) ? move_uploaded_file($f['tmp_name'], "$dir/$file") : rename($f['tmp_name'], "$dir/$file"))) return null;
    fields_write("$dir/$file.txt", ['caption' => trim(pathinfo($f['name'], PATHINFO_FILENAME))]);
    return $file;
}
