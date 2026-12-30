# Design

## Context

Der Link-Knopf fragt heute mit `prompt()` nach einer Adresse. Gespeicherter Text läuft durch die Erlaubnisliste in `core/html.php`; beim Anzeigen setzt `text_html()` Bilder ein und passt Adressen an.

## Goals / Non-Goals

**Goals:** Ziel in wenigen Tastendrücken wählen; Links überstehen Verschieben und Umbenennen.

**Non-Goals:** Links auf Überschriften innerhalb einer Seite, Liste „Was verweist hierher“, Umwandeln vorhandener Adressen, Linkfelder außerhalb des Fließtexts.

## Decisions

- **Gespeichert wird `href="seite:<Kennung>"`** für Seiten und Artikel. Alternative: die Adresse speichern und bei jedem Verschieben alle Texte umschreiben. Das ändert fremde Einträge und deren Fassungen.
- **Aufgelöst wird an einer Stelle**, die `text_html()` und `first_paragraph()` gemeinsam nutzen, mit denselben Prüfungen wie beim Aufruf der Seite (`visible()` und `lesbar()`). Entwürfe sind auch für Angemeldete ohne Link.
- **Die Ziele holt der Editor erst beim ersten Öffnen** des Dialogs aus dem Backend (Kennung, Titel, Ort, Status) und filtert im Browser. So wächst die Seite des Editors nicht mit der Zahl der Einträge.
- **Der Dialog** ist ein `dialog`-Element mit Suchfeld und Liste, ohne Bibliothek. Er ersetzt auch das Ändern und Entfernen eines Links. Escape behandelt er selbst, weil das Ereignis `close` zu spät kommt, um die Schreibmarke zurückzusetzen.

## Risks / Trade-offs

- [Eigene Vorlagen geben gespeichertes HTML an `text()` vorbei aus] → dort stünde `seite:…` im Link; die Vorlagen des Kerns und der Themes werden geprüft.
- [Zurück auf einen älteren Kern] → interne Links verlören beim nächsten Speichern ihr Ziel; im CHANGELOG vermerken.
