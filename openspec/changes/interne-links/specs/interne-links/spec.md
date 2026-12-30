# Spec Delta

## Purpose

Redakteure verweisen im Text schnell auf Seiten und Artikel der eigenen Website, und diese Verweise bleiben gültig, wenn sich Adressen ändern.

## ADDED Requirements

### Requirement: Ziel nach Titel wählen
Der Editor MUST beim Setzen eines Links Seiten und Artikel nach ihrem Titel finden lassen, ganz mit der Tastatur bedienbar, und gleichlautende Titel durch ihren Ort unterscheiden. Er SHALL nur Ziele anbieten, die die angemeldete Person lesen darf, und Entwürfe als solche kennzeichnen.

#### Scenario: Markierter Text
- **WHEN** ein Redakteur Text markiert, Strg oder Cmd + K drückt, einige Buchstaben eines Titels tippt und Enter drückt
- **THEN** ist der markierte Text mit dieser Seite verlinkt

#### Scenario: Ohne Markierung
- **WHEN** ein Redakteur `[[` tippt und ein Ziel wählt
- **THEN** steht an der Stelle der Titel des Ziels als Link, ohne die Klammern

#### Scenario: Abbrechen
- **WHEN** der Dialog mit Escape geschlossen wird
- **THEN** bleibt der Text unverändert und die Schreibmarke an ihrer Stelle

#### Scenario: Adresse nach außen
- **WHEN** statt eines Titels eine Adresse mit `https://` oder eine E-Mail-Adresse eingegeben wird
- **THEN** wird ein gewöhnlicher Link auf diese Adresse gesetzt

### Requirement: Link bleibt nach dem Verschieben gültig
Ein interner Link MUST beim Anzeigen zur jeweils aktuellen Adresse des Ziels führen.

#### Scenario: Seite verschoben
- **WHEN** das Ziel eines Links unter eine andere Seite verschoben wird
- **THEN** führt der Link ohne erneutes Bearbeiten an den neuen Ort

### Requirement: Ziel nicht erreichbar
Ist das Ziel gelöscht, noch Entwurf oder für die lesende Person gesperrt, MUST der Linktext ohne Link erscheinen und die Ausgabe MUST weder Adresse noch Kennung des Ziels enthalten.

#### Scenario: Gelöschtes Ziel
- **WHEN** die Zielseite im Papierkorb liegt
- **THEN** steht der Text ohne Link da, und nach dem Wiederherstellen führt er wieder zur Seite

#### Scenario: Gesperrtes Ziel
- **WHEN** jemand ohne Leserecht für das Ziel die Seite mit dem Link liest
- **THEN** enthält die Seite nur den Text
