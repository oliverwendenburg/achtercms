<?php
// Modul "Archiv": /artikel/, /artikel/JJJJ/ und /artikel/JJJJ/M/, je mit ?seite=2
return function (string $path): bool {
    global $base;
    if (!artikel_an() || !preg_match('~^artikel(?:/(\d{4})(?:/(\d{1,2}))?)?$~', $path, $m)) return false;
    // Das Filterformular schickt ?jahr=…&monat=…, daraus wird die lesbare Adresse
    if (isset($_GET['jahr'])) {
        $y = (int)$_GET['jahr']; $mon = (int)($_GET['monat'] ?? 0);
        header("Location: {$base}artikel/".($y ? sprintf('%04d/', $y).($mon ? "$mon/" : '') : ''), true, 302); exit;
    }
    $year = $m[1] ?? ''; $month = (int)($m[2] ?? 0);
    $all = published();
    $prefix = $year.($month ? sprintf('-%02d', $month) : '');
    $months = array_map(fn($i) => (int)substr($i['date'], 5, 2), array_filter($all, fn($i) => $year !== '' && str_starts_with($i['date'], $year)));
    $page = archive_page() ?: null;
    if ($page && !lesbar($page)) return false;
    view('artikelliste', [
        'page' => $page ? item_get($page['id']) : null, 'title' => $page['title'] ?? 'Archiv', 'year' => $year, 'month' => $month,
        'years' => array_values(array_unique(array_map(fn($i) => substr($i['date'], 0, 4), $all))),
        'months' => array_values(array_unique($months)),
        'paging' => paging(array_filter($all, fn($i) => str_starts_with($i['date'], $prefix)), theme()['artikel_pro_seite'] ?? 20),
    ]);
    return true;
};
