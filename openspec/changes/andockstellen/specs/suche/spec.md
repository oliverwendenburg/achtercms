# Spec Delta

## MODIFIED Requirements

### Requirement: Nur Sichtbares finden
Das System MUST ausschließlich veröffentlichte Einträge mit veröffentlichten Elternseiten anzeigen, die die suchende Person lesen darf. Auch die Trefferzahl MUST nur diese Einträge zählen.

#### Scenario: Offline genommen
- **WHEN** ein Artikel offline genommen wurde
- **THEN** taucht er in den Treffern nicht mehr auf

#### Scenario: Unterschiedliche Rechte
- **WHEN** zwei Personen mit verschiedenen Leserechten nacheinander dasselbe Wort suchen
- **THEN** sieht jede nur Treffer und Trefferzahl der für sie lesbaren Einträge
