# Änderungen

## Unveröffentlicht
- Editor: Jeder Block ist eine eigene Karte, die Werkzeuge stehen am aktiven Block, Seltenes unter „Mehr“
- Layout: Blöcke nebeneinander (1/4 bis 3/4) und Abschnitte, die selbst Blöcke enthalten
- Neben schmaleren Blöcken steht ein „＋“ für den freien Bereich, der neue Block bekommt gleich die passende Breite; die volle Breite heißt 1/1
- Neuer Block „Tabelle“ mit Überschrift und Option „Datentabelle“, Einfügen aus Excel und Numbers
- Bestehende Einträge bleiben unverändert; Tabellen im Text lassen sich als Block herauslösen
- Editor: Wer während des Speicherns weiterschreibt, verliert den Hinweis „Nicht gespeichert“ nicht mehr; ein Doppelklick speichert nur einmal
- Nach einem Update lädt der Browser Stile und Skripte des Backends von selbst neu
- Backend in kleinere Dateien aufgeteilt (siehe `docs/entwicklung/architektur.md`). `core/` beim Update vollständig hochladen
- `tools/browser.mjs` prüft den Editor in einem echten Browser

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
- `tools/test.py` prüft diese Punkte
- Frühere Fassungen: die letzten 30 Stände je Eintrag ansehen und wiederherstellen; entfernte Dateien kommen dabei zurück
- Uhrzeiten in deutscher Zeit (config.php: `zeitzone`)
- Blockmenü aufgeräumt: Text und Galerie vorn, der Rest unter „Mehr“
- Große Dateien werden in Stücken hochgeladen, unabhängig von der PHP-Upload-Grenze
- Blöcke für Seiten und Artikel, Dateiliste je Eintrag, Video, Audio und Dokumente; Seitentypen vererben Felder und Blöcke
- `tools/paket.py` ohne Angabe (Neuinstallation) lief in einen Fehler
- Seitentypen mit festen Feldern und Listen (`core/felder.php`), Werte fließen in die Suche ein. Der Kalender erwartet vom Theme `zeit`, `ort`, `hinweis` statt `zusatz`
- Module dürfen in modules/ der Website liegen und eigene Vorlagen mitbringen
- Modul kalender: Termine als iCal-Abo (/termine.ics)
- Entwicklerdokumentation, OpenSpec-Spezifikationen, kommentierter Quelltext, tools/funktionen.py
- PDF-Anhänge im Editor, Bildausrichtung im Text, Seitenlinks in Unterordnern
- Neues Standard-Theme mit Beispielseiten
- Modul Statistik
- `tools/paket.py`: Auslieferung mit festen Dateirechten, Rechte in der Anleitung beschrieben
