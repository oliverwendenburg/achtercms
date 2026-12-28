# editor Specification

## Purpose
Artikel und Seiten im Backend schreiben, prüfen und veröffentlichen.

## Requirements

### Requirement: Entwurf und Veröffentlichung
Das System MUST neue Einträge als Entwurf anlegen und erst auf Veröffentlichen öffentlich machen.

#### Scenario: Neuer Artikel
- **WHEN** ein Redakteur einen Artikel anlegt
- **THEN** ist er für Besucher nicht sichtbar

### Requirement: Gefiltertes HTML
Das System MUST gespeicherten Text auf eine Erlaubnisliste von Elementen, Attributen und Klassen beschränken.

#### Scenario: Skript einfügen
- **WHEN** der Text ein script-Element enthält
- **THEN** wird es samt Inhalt entfernt

### Requirement: Stabile Adresse
Das System MUST den Kurznamen in der Adresse eines Eintrags nach dem ersten Veröffentlichen beibehalten, auch wenn sich der Titel ändert.

#### Scenario: Titel ändern
- **WHEN** der Titel eines veröffentlichten Artikels geändert wird
- **THEN** bleibt die Adresse gleich

### Requirement: Vorschau
Das System MUST Angemeldeten eine Vorschau auch von Entwürfen zeigen.

#### Scenario: Entwurf ansehen
- **WHEN** ein Redakteur auf Vorschau klickt
- **THEN** erscheint der Eintrag im Aussehen der Website

### Requirement: Blöcke als Karten
Der Editor MUST jeden Block als eigene Karte zeigen und nur dem aktiven Block Werkzeuge geben.

#### Scenario: In einen Text klicken
- **WHEN** ein Redakteur in den Text eines Blocks klickt
- **THEN** wird dieser Block hervorgehoben und trägt die Werkzeuge, alle anderen nicht

#### Scenario: Nebeneinander ziehen
- **WHEN** ein Block an den linken oder rechten Rand eines anderen gezogen wird
- **THEN** stehen beide nebeneinander

### Requirement: Freien Bereich füllen
Der Editor MUST neben Blöcken, die eine Reihe nicht ausfüllen, eine Schaltfläche zum Einfügen zeigen und dem neuen Block die passende Breite geben.

#### Scenario: Block schmaler machen
- **WHEN** ein Block allein in seiner Reihe von 1/1 auf 1/3 gestellt wird
- **THEN** steht daneben ein ＋, und ein dort eingefügter Block bekommt die Breite 2/3

### Requirement: Tabellen bearbeiten
Der Editor MUST aus einer Tabellenkalkulation kopierte Zellen in die Zellen einer Tabelle übernehmen und die Tabelle dabei bei Bedarf vergrößern.

#### Scenario: Tabelle in einem vorhandenen Text
- **WHEN** ein Redakteur eine Tabelle im Text als eigenen Block herauslöst
- **THEN** entstehen Text, Tabelle und Text als drei Blöcke; ohne diesen Schritt bleibt die Tabelle im Text

### Requirement: Eingaben während des Speicherns
Das System MUST Eingaben, die während eines laufenden Speicherns entstehen, als ungespeichert behandeln und einen zweiten Speichervorgang währenddessen unterdrücken.

#### Scenario: Weiterschreiben beim Speichern
- **WHEN** nach dem Klick auf Speichern weitergeschrieben wird, bevor die Antwort da ist
- **THEN** meldet der Editor die neuen Änderungen als ungespeichert und warnt beim Verlassen der Seite

#### Scenario: Doppelklick
- **WHEN** zweimal kurz hintereinander auf Speichern geklickt wird
- **THEN** wird nur einmal gesendet
