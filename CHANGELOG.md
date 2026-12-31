# Änderungen

## Unveröffentlicht
- Aus SilverStripe 2 übernommene Konten können sich mit ihrem alten Passwort anmelden (`'hash' => 'sha1$<Salt>$<Hex>'` in `data/users.php`). Beim ersten Anmelden muss ein neues Passwort gewählt werden
- Unter „Benutzer und Rechte“ lässt sich für jedes Konto verlangen, dass es beim nächsten Anmelden ein neues Passwort wählt; bei neuen Konten ist das vorausgewählt
- Artikel lassen sich unter Einstellungen abschalten (oder mit `'artikel' => false` in `config.php`). Vorhandene Artikel bleiben gespeichert, sind aber nirgends zu sehen. Statt der Artikelliste zeigt das Backend dann eine durchsuchbare Übersicht aller Seiten
- Auch die Seitengalerie lässt sich dort abschalten (`'seitengalerie' => false`). Bilder erscheinen dann nur, wo sie im Text oder in einem Block stehen
- Die Bereiche der Seitenleiste lassen sich zuklappen; wie sie anfangs stehen, legt man unter Einstellungen fest (auch „nur beim Bearbeiten aufgeklappt“)
- Module können über `andocken.php` ein eigenes Dashboard mitbringen (`dashboard`)
- Editor: Links auf eigene Seiten und Artikel setzt man über den Titel, mit dem Knopf „Link“, Strg/⌘ + K oder `[[`. Solche Links bleiben beim Verschieben richtig; ist das Ziel Entwurf, gelöscht oder gesperrt, erscheint nur der Text. Ein Zurück auf einen älteren Kern verlöre diese Links beim nächsten Speichern
- Module können über `andocken.php` Anmeldung, Rechte je Seite, Seitentypen, eigene Angaben im Editor und Skripte beitragen (siehe `docs/entwicklung/architektur.md`). Skripte erreichen den offenen Editor über `form.editor`. Ohne solche Module bleibt alles wie bisher
- Ein in `config.php` eingetragenes, aber fehlendes Modul führt zu einer Fehlermeldung statt zu einer Website ohne seine Funktionen
- Der Index wird beim ersten Aufruf nach dem Update neu aufgebaut
- Editor: Jeder Block ist eine eigene Karte, die Werkzeuge stehen am aktiven Block, Seltenes unter „Mehr“
- Layout: Blöcke nebeneinander (1/4 bis 3/4) und Abschnitte, die selbst Blöcke enthalten
- Neben schmaleren Blöcken steht ein „＋“ für den freien Bereich, der neue Block bekommt gleich die passende Breite; die volle Breite heißt 1/1
- Neuer Block „Tabelle“ mit Überschrift und Option „Datentabelle“, Einfügen aus Excel und Numbers
- Bestehende Einträge bleiben unverändert; Tabellen im Text lassen sich als Block herauslösen
- Editor: Wer während des Speicherns weiterschreibt, verliert den Hinweis „Nicht gespeichert“ nicht mehr; ein Doppelklick speichert nur einmal
- Nach einem Update lädt der Browser Stile und Skripte des Backends von selbst neu
- Backend in kleinere Dateien aufgeteilt (siehe `docs/entwicklung/architektur.md`). `core/` beim Update vollständig hochladen
- Der Router zum lokalen Ausprobieren liegt jetzt in `core/router.php`; die übrigen Entwicklungswerkzeuge gehören nicht mehr zum Repository

## 1.0.0 – 28.12.2026
Erstes Release.
- Artikel und Seiten ohne Datenbank, Seitenbaum, Entwürfe, Papierkorb
- Editor mit Bildern, Galerie, Fokuspunkt und Vorschau
- Konten mit den Rollen Admin und Redakteur, Sperre nach Fehlversuchen
- Module Suche und Archiv, Themes je Website
- Anmeldeseite mit eigenem Logo
- Gehärtet nach Sicherheitsaudit: HTML-Filter, Sicherheitsheader, Sitzungen, Sperre nicht verwendeter Bilder
- Gleichzeitiges Speichern verliert keine Einträge mehr aus dem Index; ein Schreibfehler lässt die alte Datei stehen
- Abgelaufene Sitzung: Der Editor hält sie wach, nach neuer Anmeldung lässt sich ohne Neuladen speichern
- Felder melden ungültige und zu lange Eingaben, Links ohne https:// werden ergänzt
- Dateien aus Feldern, eigenen Blöcken und Links anderer Seiten sind für Besucher erreichbar
- Unbekannte Blöcke, von Hand ergänzte Felder und unlesbare Daten bleiben beim Speichern erhalten
- Ein ladendes Video sperrt das Backend nicht mehr
- Frühere Fassungen: die letzten 30 Stände je Eintrag ansehen und wiederherstellen; entfernte Dateien kommen dabei zurück
- Uhrzeiten in deutscher Zeit (config.php: `zeitzone`)
- Blockmenü aufgeräumt: Text und Galerie vorn, der Rest unter „Mehr“
- Große Dateien werden in Stücken hochgeladen, unabhängig von der PHP-Upload-Grenze
- Blöcke für Seiten und Artikel, Dateiliste je Eintrag, Video, Audio und Dokumente; Seitentypen vererben Felder und Blöcke
- Seitentypen mit festen Feldern und Listen (`core/felder.php`), Werte fließen in die Suche ein. Der Kalender erwartet vom Theme `zeit`, `ort`, `hinweis` statt `zusatz`
- Module dürfen in modules/ der Website liegen und eigene Vorlagen mitbringen
- Modul kalender: Termine als iCal-Abo (/termine.ics)
- Entwicklerdokumentation, OpenSpec-Spezifikationen, kommentierter Quelltext
- PDF-Anhänge im Editor, Bildausrichtung im Text, Seitenlinks in Unterordnern
- Neues Standard-Theme mit Beispielseiten
- Modul Statistik
- Dateirechte in der Anleitung beschrieben
