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

### Requirement: Vererbung der Seitentypen
Artikel und Seitentypen eines Themes MUST Felder und Blockarten des Basistyps "seite" erben und eigene ergänzen können.

#### Scenario: Feld am Basistyp
- **WHEN** ein Theme dem Typ "seite" ein Feld gibt
- **THEN** haben auch Artikel dieses Feld
