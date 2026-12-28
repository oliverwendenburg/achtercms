<img src="docs/icon.svg" width="64" alt="">

# AchterCMS

Ein kleines Flat-File-CMS für Vereine und kleine Websites: reines PHP, keine Datenbank, keine Fremdbibliotheken.

![Der Editor von AchterCMS](docs/bilder/editor.png)

## Was es kann
- Artikel und Seiten mit Entwürfen, Vorschau, Seitenbaum und Papierkorb
- Seiten und Artikel aus Blöcken: Text, Galerie, Bild mit Text, Tabelle, Video, Downloads, Liste; auch nebeneinander und in Abschnitten
- Bilder per Ziehen hochladen, sortieren, Fokuspunkt setzen, Galerie
- Konten mit den Rollen Admin und Redakteur, Backend auch am Handy
- Volltextsuche und Archiv als zuschaltbare Module
- Modul `statistik`: Seitenaufrufe und Besucher ohne Cookies und ohne gespeicherte IP-Adressen; in `config.php` als erstes Modul eintragen
- Modul `kalender`: Termine des Themes als iCal-Abo unter `/termine.ics`
- Eigenes Theme je Website, Ausgaben werden automatisch maskiert

## Schnellstart
Voraussetzung: PHP 8.3+ mit GD.

```sh
git clone https://github.com/oliverwendenburg/achtercms.git
cp -R achtercms/site meine-site
php -S localhost:8000 -t meine-site achtercms/tools/router.php
```

Dann `http://localhost:8000/admin/` öffnen und das Admin-Konto anlegen (geht nur vom eigenen Rechner).

## Dokumentation
- [Installation und Betrieb](https://oliverwendenburg.github.io/achtercms/installation.html)
- [Für die Redaktion](https://oliverwendenburg.github.io/achtercms/redaktion.html)
- [Themes entwickeln](https://oliverwendenburg.github.io/achtercms/themes.html)

## Aufbau
    core/      Kern: Speicher, Anmeldung, Editor, Bilder, Standard-Theme
    modules/   zuschaltbare Funktionen
    site/      Vorlage für eine neue Website, mit Beispielseiten
    tools/     lokaler Router und Importwerkzeuge (SilverStripe 3)
    docs/      Dokumentations-Website (GitHub Pages)

## Betrieb
`python3 tools/paket.py` baut das Upload-Paket mit den richtigen Rechten (Ordner 755, Dateien 644; `--update` nur Kern und Module).
Auf dem Server braucht es Apache mit `mod_rewrite` und HTTPS. Die vollständige Anleitung samt Prüfschritten steht unter
[Installation](https://oliverwendenburg.github.io/achtercms/installation.html). Änderungen: [CHANGELOG.md](CHANGELOG.md).

## Lizenz
AchterCMS steht unter der [MIT-Lizenz](LICENSE). Die mitgelieferte Schrift Source Serif 4 steht unter der [SIL Open Font License 1.1](core/theme/assets/schrift/LIZENZ.txt).

## Dokumentation für Entwickler

Architektur, Funktionen, User-Stories, Abläufe und Code-Referenz: [docs/entwicklung](docs/entwicklung/README.md). Anforderungen nach [OpenSpec](https://github.com/Fission-AI/OpenSpec): [openspec/specs](openspec/specs).
