# Interne Links

## Why

Wer im Text auf eine andere Seite der Website verweisen will, muss heute deren Adresse kennen oder heraussuchen und in ein Eingabefeld tippen. Solche Adressen brechen, sobald die Seite verschoben wird.

## What Changes

- Der Knopf „Link“ im Editor öffnet einen kleinen Dialog statt der Abfrage des Browsers: Titel tippen, Treffer wählen, fertig. Adressen nach außen werden im selben Feld eingegeben.
- Er öffnet sich auch mit Strg/Cmd + K und beim Tippen von `[[`.
- Ohne markierten Text wird der Titel der Zielseite als Linktext eingesetzt.
- Ein interner Link merkt sich die Kennung des Ziels, nicht seine Adresse, und zeigt dadurch auch nach dem Verschieben richtig.
- Bisherige Links mit Adresse bleiben, wie sie sind.

## Capabilities

### New Capabilities

- `interne-links`: Links im Text auf Seiten und Artikel der eigenen Website setzen und beim Anzeigen auflösen.

### Modified Capabilities

## Impact

`core/schreiben.js` (Dialog), `core/html.php` (Erlaubnisliste), `core/frontend.php` (Auflösung), eine Liste der Ziele im Backend. Keine neue Abhängigkeit, keine Umstellung vorhandener Inhalte.
