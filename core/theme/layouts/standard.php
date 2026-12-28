<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title === 'Startseite' ? $site['name'] : "$title – {$site['name']}" ?></title>
    <link rel="stylesheet" href="<?= asset('style.css') ?>">
    <script src="<?= asset('theme.js') ?>" defer></script>
    <script src="<?= asset('zoom.js') ?>" defer></script>
</head>
<body class="typ-<?= $template ?>">
<a class="sprung" href="#inhalt">Zum Inhalt</a>
<header class="kopf">
    <div class="breite">
        <a class="marke" href="<?= $site['url'] ?>"><img src="<?= logo_url() ?>" alt="" width="36" height="36"> <?= $site['name'] ?></a>
        <button class="menue-knopf" type="button" aria-expanded="false" aria-controls="menue" hidden>Menü</button>
        <div id="menue">
            <nav aria-label="Hauptmenü"><?= snippet('menue', ['entries' => menu()]) ?></nav>
            <?php if ($site['search']): ?><?= snippet('suchformular') ?><?php endif ?>
        </div>
    </div>
</header>
<main id="inhalt" class="breite">
    <?= snippet('brotkrumen') ?>
    <?= $content ?>
</main>
<footer class="fuss">
    <div class="breite">
        <span><?= $site['name'] ?></span>
        <nav aria-label="Fußzeile"><?= snippet('menue', ['entries' => footer_menu()]) ?></nav>
        <a href="<?= $site['url'] ?>admin/">Anmelden</a>
    </div>
</footer>
<?= snippet('grossbild') ?>
</body>
</html>
