# bloecke Specification

## Purpose
Seiten und Artikel aus frei sortierbaren Abschnitten wie Text, Galerie, Downloads und Video zusammensetzen.

## Requirements

### Requirement: Blöcke pflegen
Das Backend MUST Blöcke hinzufügen, sortieren und entfernen können.

#### Scenario: Neuer Block
- **WHEN** ein Block hinzugefügt wird und die Seitengalerie am Ende steht
- **THEN** wird er davor eingefügt

### Requirement: Bestehende Inhalte
Das System MUST Einträge ohne gespeicherte Blöcke als Textblock mit Seitengalerie behandeln und unverändert darstellen.

#### Scenario: Speichern ohne Änderung
- **WHEN** eine solche Seite gespeichert wird
- **THEN** entsteht kein Feld Bloecke

### Requirement: Seitengalerie
Die Seitengalerie MUST alle Bilder zeigen, die kein Block und kein Text verwendet, wahlweise im Text verteilt.

#### Scenario: Bild schon verwendet
- **WHEN** ein Bild in einem Block steht
- **THEN** erscheint es nicht zusätzlich in der Seitengalerie

### Requirement: Blöcke nebeneinander
Das System MUST Blöcken eine Breite von 1/4, 1/3, 1/2, 2/3 oder 3/4 geben können und aufeinanderfolgende Blöcke mit Breite nebeneinander zeigen.

#### Scenario: Wenig Platz
- **WHEN** der verfügbare Platz schmaler als 30rem ist, etwa auf dem Handy
- **THEN** stehen die Blöcke in ihrer Reihenfolge untereinander

### Requirement: Abschnitte
Ein Abschnitt MUST andere Blöcke enthalten können, auch weitere Abschnitte bis zu einer Tiefe von drei. Die Seitengalerie gehört nicht in Abschnitte.

#### Scenario: Zu tief
- **WHEN** ein vierter Abschnitt ineinander gespeichert wird
- **THEN** meldet das System einen Fehler und speichert nicht

### Requirement: Tabellenblock
Das System MUST Tabellen als eigenen Block mit Überschrift anbieten, wahlweise als Datentabelle.

#### Scenario: Datentabelle
- **WHEN** eine Spalte einer Datentabelle nur Zahlen enthält
- **THEN** steht sie rechtsbündig

### Requirement: Vererbung der Seitentypen
Artikel und Seitentypen eines Themes MUST Felder und Blockarten des Basistyps "seite" erben und eigene ergänzen können.

#### Scenario: Feld am Basistyp
- **WHEN** ein Theme dem Typ "seite" ein Feld gibt
- **THEN** haben auch Artikel dieses Feld
