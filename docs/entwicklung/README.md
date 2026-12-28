# AchterCMS: Entwicklerdokumentation

| Dokument | Inhalt |
|---|---|
| [architektur.md](architektur.md) | Aufbau, Anfrageweg, Datenablage, Schnittstellen für Themes und Module, Sicherheit |
| [funktionen.md](funktionen.md) | Was das System kann, nach Bereichen und Rollen |
| [user-stories.md](user-stories.md) | Anforderungen aus Sicht der Beteiligten |
| [ablaeufe.md](ablaeufe.md) | Sequenzdiagramme der wichtigen Abläufe |
| [code.md](code.md) | Alle Funktionen, erzeugt aus den Quelltext-Kommentaren |
| [../../openspec/specs](../../openspec/specs) | Verbindliche Anforderungen mit Szenarien (OpenSpec) |

## Pflege

- **Verhalten ändern:** zuerst die Spezifikation, dann der Code. Mit OpenSpec liegt jeder Vorschlag unter `openspec/changes/<name>/` und wandert nach Abschluss in `openspec/specs/`.
- **Funktion ändern:** Kommentar darüber anpassen, dann `python3 tools/funktionen.py --pruefen`.
- **Ablauf ändern:** das Diagramm in `ablaeufe.md` mitziehen.

## OpenSpec verwenden

OpenSpec ist ein reines Entwicklungswerkzeug. Auf dem Webserver wird davon nichts gebraucht, die Spezifikationen sind normale Markdown-Dateien. Für das Werkzeug ist Node.js ab 22.20 nötig.

```sh
npm install -g @fission-ai/openspec@latest
openspec init                      # einmalig: richtet die Befehle für Claude Code ein
openspec validate --specs --strict
```

Danach in Claude Code: `/opsx:propose <Idee>`, umsetzen mit `/opsx:apply`, abschließen mit `/opsx:archive`. Bei Tippfehlern und kleinen Korrekturen lohnt sich der Umweg nicht.

## Stand der Qualitätssicherung

`python3 tools/test.py` prüft Speichern, Sitzung, Felder und Dateifreigabe an einer Wegwerf-Kopie von `site/`. Es braucht nur Python und php.

`node tools/browser.mjs` bedient den Editor in einem echten Browser mit Maus und Tastatur: schreiben, Blöcke ziehen, Tabellen, Dateien, Felder, speichern. Es braucht Node ab Version 22 und Chrome oder Chromium.

Vor einem Umbau ohne sichtbare Änderung einmal `node tools/browser.mjs --stand /tmp/stand` aufrufen, danach nach jedem Schritt noch einmal: Der zweite Aufruf vergleicht die berechneten Stile aller Ansichten und die gesendeten Daten mit dem ersten.
