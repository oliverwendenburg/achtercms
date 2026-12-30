# Spec Delta

## MODIFIED Requirements

### Requirement: Freigabe verwendeter Dateien
Das System SHALL eine Datei ausliefern, wenn Text, Blöcke, Felder oder eine andere sichtbare Seite sie verwenden und die Person den Eintrag lesen darf, zu dem die Datei gehört.

#### Scenario: Link von anderer Seite
- **WHEN** eine sichtbare Seite auf ein PDF einer anderen Seite verlinkt
- **THEN** können Besucher es laden

#### Scenario: Link auf eine Datei ohne Leserecht
- **WHEN** eine lesbare Seite auf ein PDF verlinkt, das zu einer für die Person nicht lesbaren Seite gehört
- **THEN** erhält die Person 404

## ADDED Requirements

### Requirement: Zwischenspeichern bei Zugangsregeln
Das System MUST Seiten und Dateien als privat und nicht speicherbar kennzeichnen, sobald ein Modul Zugang oder Leserechte regelt.

#### Scenario: Nach dem Abmelden
- **WHEN** eine Person ein PDF geöffnet hat, sich abmeldet und die Adresse erneut aufruft
- **THEN** kommt das PDF nicht aus einem Zwischenspeicher
