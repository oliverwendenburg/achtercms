# Abläufe

## Öffentliche Seite aufrufen

```mermaid
sequenceDiagram
    actor B as Besucher
    participant A as app.php
    participant F as frontend.php
    participant M as Module
    participant S as store.php
    participant T as template.php
    B->>A: GET /verein/vorstand/
    A->>A: zugang_pruefen(path), Module dürfen abweisen
    A->>F: frontend_route(path)
    F->>M: run_modules(path)
    Note over M: statistik merkt den Aufruf vor
    M-->>F: nicht zuständig
    F->>S: items() (nur Lesbares) und visible()
    alt gefunden, lesbar und sichtbar
        S-->>F: Eintrag
        F->>T: view(Vorlage, Daten)
        T-->>B: 200 mit Content-Security-Policy
    else unbekannt, gesperrt oder Entwurf
        F->>T: view(fehler)
        T-->>B: 404
    end
    Note over M,S: nach der Ausgabe zählt statistik_zaehlen()
```

## Erste Einrichtung

```mermaid
sequenceDiagram
    actor A as Admin
    participant Z as admin-konten.php
    participant D as data/
    A->>Z: GET /admin
    Z->>D: Gibt es Konten?
    alt Aufruf vom eigenen Rechner
        Z-->>A: Formular "Admin-Konto anlegen"
        A->>Z: E-Mail und Passwort
        Z->>D: users.php mit Passwort-Hash
        Z-->>A: angemeldet
    else Aufruf von außen
        Z-->>A: nur Hinweis, keine Einrichtung
    end
```

## Anmelden

```mermaid
sequenceDiagram
    actor R as Redakteur
    participant Z as admin.php
    participant A as auth.php
    participant D as data/
    R->>Z: E-Mail, Passwort, CSRF-Token
    Z->>A: csrf_check() und login()
    A->>D: throttle.json lesen
    alt gesperrt
        A-->>R: "Zu viele Versuche"
    else Passwort richtig
        A->>D: Zähler löschen
        A-->>R: neue Sitzung, Weiterleitung
    else Passwort falsch
        A->>D: Zähler erhöhen
        A-->>R: "E-Mail oder Passwort stimmt nicht"
    end
```

## Artikel schreiben und veröffentlichen

```mermaid
sequenceDiagram
    actor R as Redakteur
    participant J as editor.js
    participant Z as admin-editor.php
    participant S as store.php
    participant C as content/
    R->>Z: Neuer Artikel
    Z->>S: item_put() als Entwurf
    S->>C: artikel/_drafts/ anlegen
    Z-->>R: Editor mit Version 1
    R->>J: Titel und Text schreiben
    R->>J: Veröffentlichen
    J->>Z: POST admin/save/id (Version, Status online)
    Z->>Z: Recht und Version prüfen, clean_html()
    alt Version veraltet
        Z-->>J: 409
        J-->>R: "Jemand anderes hat inzwischen gespeichert"
    else in Ordnung
        Z->>S: item_put()
        S->>C: Ordner nach artikel/Jahr/ verschieben
        S->>S: Index speichern, Suche als veraltet markieren
        Z-->>J: neue Version
        J-->>R: "Gespeichert"
    end
```

## Bild hochladen und ausliefern

```mermaid
sequenceDiagram
    actor R as Redakteur
    participant J as dateien.js
    participant Z as admin-editor.php
    participant M as media.php
    participant C as content/
    participant K as data/cache/
    actor B as Besucher
    R->>J: Fotos hineinziehen
    J->>J: sehr große Fotos verkleinern
    J->>Z: POST admin/upload/id
    Z->>M: media_upload()
    M->>C: neu kodiert speichern (ohne Metadaten)
    Z-->>J: Dateiname
    R->>J: Speichern
    B->>M: GET media/id/_900/foto.jpg
    M->>M: veröffentlicht oder berechtigt?
    alt nein
        M-->>B: 404
    else ja
        opt Fassung fehlt oder ist älter
            M->>K: verkleinern
        end
        M-->>B: Bild
    end
```

## Seite im Baum verschieben

```mermaid
sequenceDiagram
    actor R as Redakteur
    participant J as admin.js
    participant Z as admin-baum.php
    participant S as store.php
    R->>J: Seite ziehen und ablegen
    J->>Z: POST admin/tree (id, Ziel, Position)
    Z->>Z: nicht unter sich selbst, darf() für Seite und Ziel
    loop jede Seite der Zielebene
        Z->>S: item_put() mit neuer Reihenfolge
    end
    Z->>Z: melden() an die Module
    Z-->>J: ok
    J-->>R: Baum neu geladen
```

## Suchen

```mermaid
sequenceDiagram
    actor B as Besucher
    participant M as Modul suche
    participant I as suche-index.php
    participant C as content/
    B->>M: GET /suche?q=foerderer
    alt Index veraltet
        M->>C: nur geänderte Einträge neu lesen
        M->>I: Index schreiben
    end
    M->>I: Zeilen mit allen Wörtern
    M->>M: nur Sichtbares und Lesbares bewerten und sortieren
    M->>C: Ausschnitte lesen
    M-->>B: Treffer mit Hervorhebung
```

## Statistik zählen

```mermaid
sequenceDiagram
    participant M as statistik_zaehlen()
    participant H as heute.json
    participant N as Monatsdatei
    Note over M: nur GET mit Status 200, ohne Sitzungs-Cookie, kein Bot
    M->>H: Tageswert prüfen
    opt neuer Tag
        M->>H: neuer Zufallswert, Liste leeren
    end
    M->>H: Prüfwert aus Zufallswert, IP und Browser
    M->>N: Aufruf und gegebenenfalls Besucher addieren
```

## Löschen

```mermaid
sequenceDiagram
    actor R as Redakteur
    participant Z as admin.php
    participant S as store.php
    participant C as content/
    R->>Z: POST admin/delete/id
    alt Seite online oder mit Unterseiten
        Z-->>R: 409 mit Erklärung
    else erlaubt
        Z->>S: item_delete()
        S->>C: nach _trash/ verschieben
        S->>S: Index neu aufbauen
        Z-->>R: Artikelliste
    end
```

## Recht an einem Eintrag prüfen

```mermaid
flowchart TD
    Q[darf: Person, Frage, Eintrag] --> H{Modul mit darf?}
    H -->|nein| K[Regel des Kerns]
    H -->|ja| L{Ändern oder Anlegen?}
    L -->|ja| V[Eintrag bzw. Elternseite muss lesbar sein] --> U
    L -->|nein, Lesen| E[Eintrag und alle übergeordneten Seiten] --> U
    U{Antworten der Module} -->|eines lehnt ab| N[nein]
    U -->|eines erlaubt| J[ja]
    U -->|keines| K
```

## Update einer Website

```mermaid
sequenceDiagram
    actor A as Admin
    participant W as Webserver
    A->>W: core/ in core-alt/ umbenennen
    A->>W: neue core/ und modules/ hochladen
    Note over W: content/, data/, theme/, config.php bleiben
    A->>W: Website und Backend prüfen
```
