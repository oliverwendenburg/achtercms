# Tasks

## 1. Grundlage

- [x] 1.1 `andocken.php` aktiver Module laden, fehlendes Modul beendet den Aufruf mit Fehler; Test mit fehlendem Ordner
- [x] 1.2 Testmodul anlegen, das jede Andockstelle nutzt, nur für Tests; Test: ohne dieses Modul sind Ausgaben einer Beispielwebsite vor und nach dem Umbau gleich

## 2. Anmeldung und Zugang

- [x] 2.1 `zugang` vor `media/` und vor den Modulseiten aufrufen; Test: Seite, Suche, Bild, PDF und Vorschau ohne Anmeldung abgewiesen, Theme-Dateien erreichbar
- [x] 2.2 `konto` in `user()` einbinden, Herkunft und Anzeigename führen; Test: gleicher Name wie lokaler Admin erhält keine Rechte, Fassungen nennen den Anzeigenamen
- [x] 2.3 Backend ohne Rechte antwortet 403; Test mit Konto ohne Schreibrecht

## 3. Rechte

- [x] 3.1 `darf()` einführen und `can_edit()`, `may_pages()` und die Verzweigung in `admin_route()` darauf umstellen; Test: Erlauben, Ablehnen, Überlassen, zwei Module uneins
- [x] 3.2 `lesbar()` in Seitenaufruf, Menü, Fußzeile, Artikellisten und `items()` für Vorlagen; Test: gesperrte Seite liefert 404 und fehlt in jeder Liste
- [x] 3.3 Seitenbaum, Elternauswahl, Anlegen und Verschieben prüfen Quelle und Ziel; Test mit gefälschter Anfrage
- [x] 3.4 `media_serve()` und `media_datei()` nach dem Eintrag der Datei prüfen, private Kopfzeilen setzen; Test: Link von lesbarer Seite auf gesperrte Datei ergibt 404
- [x] 3.5 Suche: gemeinsamer Index, Filter je Person; Test mit zwei Personen in beiden Reihenfolgen

## 4. Inhalte

- [x] 4.1 Seitentypen und Blockarten aus Modulen in `seitentyp()` einmischen; Test: Reihenfolge Theme, Modul, Kern und Erhalt der Daten bei abgeschaltetem Modul
- [x] 4.2 Eigenschaften anzeigen, prüfen, speichern und in den Index v4 übernehmen; Test: abgelehnte Änderung schreibt nichts, Wiederherstellen einer Fassung ändert sie nicht
- [x] 4.3 Skripte und Stile von Modulen im Backend laden; Browsertest ohne Meldung der Content-Security-Policy
- [x] 4.4 `geaendert` nach Speichern, Verschieben, Wiederherstellen und Löschen; Test: Unterseiten einer verschobenen Seite werden mit alter und neuer Adresse gemeldet

## 5. Gesamtprüfung

- [x] 5.1 Architektur, Abläufe, Codeliste und Changelog beschreiben die Andockstellen; Prüfung der Funktionskommentare läuft fehlerfrei
- [x] 5.2 Demo-Website durchklicken und Stilvergleich im Browser ohne Unterschied
