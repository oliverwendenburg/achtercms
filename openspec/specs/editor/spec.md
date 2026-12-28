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
