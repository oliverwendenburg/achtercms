# Funktionen

## Rollen

| Rolle | Darf |
|---|---|
| Besucher | Website lesen und suchen |
| Redakteur | Artikel schreiben (alle oder nur eigene, einstellbar), bei Freigabe auch Seiten und das Modul Statistik |
| Admin | alles, zusätzlich Benutzer, Rechte, Logo, Index neu aufbauen |

## Backend (`/admin`)

**Anmelden.** E-Mail und Passwort (mindestens 10 Zeichen). Sperre für 15 Minuten nach 8 Fehlversuchen je Konto und Adresse oder 30 je Adresse. Ein geändertes Passwort beendet bestehende Sitzungen dieses Kontos.

**Artikelliste.** 40 je Seite, Suche nach Titel und Filter Online/Entwürfe, beides ohne Neuladen.

**Editor.**
- Titel, Datum (Artikel) bzw. übergeordnete Seite und Menübereich (Seiten)
- Überschriften, Zitat, Fett, Kursiv, Unterstrichen, rot, groß, klein, durchgestrichen, hoch, tief
- Listen mit Einzug, Ausrichtung, Links, Trennlinie, HTML-Quelltext; Seltenes steht unter "Mehr"
- Rechtsklick-Menü, Rückgängig und Wiederholen, "Zurücksetzen" auf den gespeicherten Stand
- Seitentyp wählen, wenn das Theme Typen beschreibt. Darunter erscheinen nach dem Speichern dessen Felder; Listeneinträge lassen sich ergänzen, sortieren und entfernen
- Blöcke: Text, Bild, Bild mit Text, Tabelle, Galerie, Video oder Audio, Downloads, Liste, Abschnitt, Seitengalerie; für Seiten und Artikel. Jeder Block ist eine Karte, der aktive trägt die Werkzeuge
- Layout: Breite je Block (1/4 bis 3/4 oder voll), Abschnitte mit eigenen Blöcken und Hintergrund. Anordnen durch Ziehen (am Rand eines Blocks: nebeneinander) oder über das Menü der Karte
- Tabellen: Kopfzeile, Zeilen und Spalten, Einfügen aus Excel und Numbers, Tab springt zur nächsten Zelle; "Datentabelle" tönt Zeilen, stellt Zahlen rechts und hält die Kopfzeile fest. Tabellen in älteren Texten lassen sich als Block herauslösen
- Dateiliste je Eintrag: Bilder, PDF, Office, OpenDocument, TXT, CSV, MP4, WebM, MP3, M4A; Upload dort oder im Block; große Dateien in Stücken bis 500 MB (`max_upload` in `config.php`, in MB)
- Vorschau, Speichern als Entwurf, Veröffentlichen, offline nehmen
- Schutz vor gegenseitigem Überschreiben durch eine Versionsnummer

**Bilder und PDFs.** Hineinziehen oder auswählen, sehr große Fotos werden schon im Browser verkleinert. Reihenfolge durch Ziehen, Bildunterschrift, Fokuspunkt, Einsetzen in den Text (links, mitte, rechts), "Automatisch im Text verteilen". PDFs werden als Link eingefügt.

**Seitenbaum.** Bereiche Hauptmenü, Fußzeile, Nicht verlinkt. Ziehen ändert Reihenfolge und Ebene. Eine Seite, die online ist oder Unterseiten hat, lässt sich nicht löschen.

**Benutzer und Einstellungen** (nur Admin). Konten anlegen, Passwort setzen, Rolle wählen, löschen (nicht das eigene), Rechte der Redakteure, Logo.

## Öffentliche Website

| Adresse | Inhalt |
|---|---|
| `/` | Startseite |
| `/<seite>/<unterseite>/` | Seiten |
| `/artikel/`, `/artikel/2026/`, `/artikel/2026/10/` | Archiv |
| `/artikel/2026/10/20/<kurzname>/` | Artikel |
| `/suche?q=` | Suche |

## Module

| Modul | Funktion | Daten |
|---|---|---|
| `archiv` | Artikelübersicht nach Jahr und Monat mit Blättern | keine eigenen |
| `suche` | Volltextsuche, Treffer hervorgehoben, Umlaute und Umschreibung gleich | `data/suche-index.php` |
| `statistik` | Aufrufe, Besucher, Seiten, Herkunft, Geräte für 7, 30, 90 Tage oder 12 Monate | `data/statistik/` |
| `kalender` | Termine als Abo unter `/termine.ics`, Quelle ist `theme()['termine']` | keine eigenen |


## Auslieferung

Hochgeladen wird der Ordner der Website mit `core/` und `modules/`, bei einem Update nur diese beiden (siehe [Installation](https://oliverwendenburg.github.io/achtercms/installation.html)).
