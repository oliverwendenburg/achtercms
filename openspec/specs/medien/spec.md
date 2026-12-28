# medien Specification

## Purpose
Bilder, Dokumente, Video und Audio je Seite hochladen, verarbeiten und geschützt ausliefern.

## Requirements

### Requirement: Uploads neu kodieren
Das System MUST Bilder beim Hochladen neu kodieren, sodass Metadaten wie GPS entfallen, und andere Dateien nur annehmen, wenn die Endung erlaubt ist (PDF, Office, OpenDocument, TXT, CSV, MP4, WebM, MP3, M4A) und der Inhalt dazu passt.

#### Scenario: Andere Datei
- **WHEN** eine PHP-Datei als Bild hochgeladen wird
- **THEN** wird sie abgelehnt

### Requirement: Verkleinerte Fassungen und Fokuspunkt
Das System MUST Größen und Zuschnitte bei Bedarf erzeugen und den Fokuspunkt berücksichtigen.

#### Scenario: Zuschnitt
- **WHEN** ein Theme ein Bild in 1280x600 anfordert
- **THEN** bleibt der Fokuspunkt im Ausschnitt

### Requirement: Schutz unveröffentlichter Dateien
Das System MUST Dateien von Entwürfen sowie nicht verwendete Dateien nur Angemeldeten mit Recht am Eintrag ausliefern.

#### Scenario: PDF eines Entwurfs
- **WHEN** ein Besucher die Adresse aufruft
- **THEN** erhält er 404

### Requirement: Dateiliste je Eintrag
Das Backend MUST alle Dateien eines Eintrags in einer Liste zeigen, auch die in einem Block hochgeladenen, und vor dem Löschen verwendeter Dateien warnen.

#### Scenario: Löschen
- **WHEN** eine Datei gelöscht und der Eintrag gespeichert wird
- **THEN** ist sie aus allen Blöcken ausgetragen und bei den früheren Fassungen aufgehoben

### Requirement: Große Dateien
Das System MUST Dateien oberhalb der PHP-Upload-Grenze in Stücken annehmen, nach einer Störung fortsetzen und das Ergebnis wie einen normalen Upload prüfen.

#### Scenario: Video über der Grenze
- **WHEN** eine Datei größer als die PHP-Grenze und kleiner als die eingestellte Höchstgröße hochgeladen wird
- **THEN** liegt sie unverändert in der Dateiliste

### Requirement: Teilabrufe
Das System MUST Video und Audio in Teilen ausliefern.

#### Scenario: Bereichsanfrage
- **WHEN** ein Browser die ersten zehn Byte anfordert
- **THEN** erhält er Status 206 mit diesen Byte

### Requirement: Freigabe verwendeter Dateien
Das System SHALL eine Datei öffentlich ausliefern, wenn Text, Blöcke, Felder oder eine andere sichtbare Seite sie verwenden.

#### Scenario: Link von anderer Seite
- **WHEN** eine sichtbare Seite auf ein PDF einer anderen Seite verlinkt
- **THEN** können Besucher es laden
