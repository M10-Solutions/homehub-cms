# Changelog

## 1.3.0 – Markdown, Export und Administration (29.11.2026)

- Technische Bereinigung: obsolete Medien-CSS-Regeln entfernt, gemeinsame Admin-Titelklassen verwendet und zwei bestehende UAT-002c.1-Prüfungen wieder in die QA-Suite aufgenommen.
- IDEA-35: Bestandsübersicht auf der Admin-Einstiegsseite, fünf Kennzahlenkarten ausschliesslich für Administratoren; Visuelle Abnahme und Regression laut Betreiber erfolgreich.

- Deutsche Alert-Anzeigetitel in CMS, Vorschau, PDF und ODT; GitHub-Marker unverändert. Betreiberabnahme und Regression laut Betreiber erfolgreich.
- IDEA-27: fünf GitHub-kompatible Alerts und normale Quotes mit einheitlicher beidseitiger Einrückung; Font Awesome in CMS/PDF, eingebettete SVG-Icons in ODT.
- GFM-Durchstreichen und native ODT-Textausrichtung; kompakte Codeblöcke mit Syntaxfarben, einheitlicher Abstand nach Tabellen und Codeblöcken.
- GFM-Aufgabenlisten im gemeinsamen Renderer aktiviert; Checkboxen ersetzen Aufzählungspunkte, statische PDF-Symbole und native ODT-Listenmarkierungen; einheitlicher Textbeginn aller Listenarten. Abschliessende visuelle Abnahme und Regression laut Betreiber erfolgreich.
- HomeHub-konforme Exportformat-Auswahl und Code-Kopierfunktion mit HTTP-Fallback.
- Visuelle Abnahme und Regression des letzten Entwicklungsstands laut Betreiber erfolgreich; IDEA-27 abgeschlossen. Keine neuen Laufzeitabhängigkeiten oder Datenmigrationen. Anwendungsversion `1.3.0-20261129`; finale Betreiberfreigabe am 29.11.2026 erteilt.

- IDEA-30/31/32: Admin-Version, alphabetische Navigation und Seitentitel im Papierkorb implementiert; Visuelle Abnahme und Regression laut Betreiber erfolgreich.

- IDEA-33: Medienverwaltung mit Ordnerbaum, Raster-/Listenansicht, zentraler Toolbar, Upload-Dialog, Ordnerumbenennung und Löschen leerer Ordner sowie Zielverzeichnisbrowser für Einzel- und Sammelverschiebungen.
- Einheitliche Admin-Titel, Beschreibungen und Toolbars; keine redundante Navigation auf der Einstiegsseite.
- Benutzerhandbuch aktualisiert; technische Bereinigung und abschliessende Entwicklungsregression laut Betreiber erfolgreich. Finale visuelle NAS-Abnahme, Regression und Versionsanzeige laut Betreiber erfolgreich; Veröffentlichung, CI und Audit noch nicht bestätigt. Siehe docs/ACCEPTANCE.md.

## 1.2.0 – Kapitelstrukturen verschieben (27.11.2026)

Anwendungsversion `1.2.0-20261127`. Release Candidate laut Betreiber erfolgreich getestet; endgültige Betreiberfreigabe am 27.11.2026 erteilt. Veröffentlichung laut Betreiber erfolgt; CI und Audit nicht separat bestätigt.

- Verschieben-Dialog: kürzere Beschriftungen, dezente Zielpfadvorschau, kontextabhängiger ACL-Hinweis und keine technischen ID-Hinweise.

- Navigation: zustandsabhängige Ordnersymbole; Verschieben-Dialog: mobiler Verzeichnisbrowser mit Breadcrumb, direkter Unterordnerauswahl und gemeinsamen Ordnersymbolen.

- IDEA-19: Verschieben und Umbenennen ganzer Kapitelstrukturen im bestehenden Dialog; ACL-, Lease-, Revisions- und Pfadprüfungen. Zielprüfung im Dialog mit deaktiviertem Aktionsbutton bei Konflikten; keine doppelte Bestätigung. Funktionale und visuelle NAS-Abnahme sowie Regression vor Versionspflege laut Betreiber erfolgreich.
- Keine neuen Abhängigkeiten oder erforderlichen Datenmigrationen. IDEA-19 abgeschlossen; finale Releaseprüfung siehe ACCEPTANCE.md.

## 1.1.1 – UX-Optimierungen und Wartung (27.11.2026)

Anwendungsversion `1.1.1-20261127`. GitHub-Commit und Release am 27.11.2026 laut Betreiber erfolgreich; Tag `v1.1.1`, Paket `homehub-1.1.1-final.zip`.

- Nach Veröffentlichung: SDD-Dokumentationskonsolidierung am 27.11.2026 abgenommen und formell abgeschlossen (ohne Versionsänderung). Normative Dokumente funktional bzw. thematisch gegliedert und nummeriert; Historie, Abnahmen, Pendenzen und Betrieb getrennt. PROJECT.md aufgelöst, TESTING.md durch ACCEPTANCE.md und docs/README.md durch OPERATIONS.md ersetzt.

- IDEA-20/21: Markdown-Leerzeilen erhalten; Web-Bild-Tooltip präzisiert.
- IDEA-22/23: kontextabhängige ACL-Auswahl, redaktionelle Metadaten im Seitenkopf, ausklappbare Beschreibung und Schlagworte, gemeinsame Speicherung mit Revisions- und Lease-Prüfung.
- IDEA-25: gemeinsamer Exportdialog für angemeldete Benutzer, PDF-Einzelseitenexport für Gäste.
- Redundante Eyebrow und Bearbeiten-Pill entfernt; CSS, SDD und Beispielhandbuch konsolidiert.
- Keine neuen Abhängigkeiten oder erforderlichen Datenmigrationen. IDEA-24 zurückgestellt.

## 1.1.0 – Papierkorb, Sicherheit und ODT-Gestaltung (26.11.2026)

Anwendungsversion `1.1-20261126`. Veröffentlichung am 26.11.2026 laut Betreiber.

- ODT: typografisch überarbeitete Referenzvorlage und nachträgliche Formatierung der Pandoc-Tabellenzellen.

- MED-SEC / EXP-SEC: seitengebundener Medienzugriff und einheitliche Referenzprüfung für Exporte.
- TRASH-001: Papierkorb, rekursives Löschen, Admin-Toolbar und Mehrfachaktionen.
- SDD: Aufteilung in SPEC-EDITOR.md und SPEC-ADMIN.md.
- Keine neuen Abhängigkeiten oder erforderlichen Datenmigrationen. IDEA-19 bleibt im Backlog.

## 1.0.1 – Small UX improvements and bugfixes (25.11.2026)

Anwendungsversion `1.0-20261125`.

- QA-002: temporäre Testverzeichnisse einschliesslich versteckter Dateien bereinigen.
- UI-013: neuer Header-Untertitel, ausgerichteter Navigationstoggle und einheitlicher Admin-Logout mit Weiterleitung zur Startseite.
- Kapitel-Exportdialog schliesst bei gültigem Exportstart; Live-Pfadkonfliktprüfung bei neuen Wiki-Seiten mit Fehleranzeige im Dialog.
- Einheitliche Icons in modalen Dialogheadern.
- README, Screenshot und SDD-Dokumentation aktualisiert.
- Keine neuen Abhängigkeiten oder Datenmigrationen.

## 1.0.0 – erster öffentlicher Release (25.11.2026)

Anwendungsversion `1.0-20261124`. Öffentliche Veröffentlichung am 25.11.2026 laut Betreiber.

- Rollenbezeichnungen member/visitor durch editor/reader ersetzt; Legacy-Kompatibilität erhalten. Redaktionelle Entwurfsnavigation UAT-002c durch UAT-002c.1/.2 abgelöst.
- Markdown-Wiki, Editor, Medien, Suche, Schlagwörter und Kapitelberechtigungen.
- Mehrbenutzerbetrieb mit Bearbeitungssperren, responsive Navigation, Light-/Dark-Mode.
- PDF-, ODT- und ZIP-Export, browserbasierte Ersteinrichtung.
- Restriktive Behandlung ungültiger Seitenmetadaten.
- Beispielstruktur und integriertes Benutzerhandbuch.
- GPLv3+, Copyright M10-Solutions, portable Docker-Konfiguration, fixierte Composer-Abhängigkeiten und vorbereitete GitHub-QA.

- Prism 1.30.0 mit dokumentierten Quellen; eigene LibreOffice-ODT-Vorlage.
- Vier SDD-Grundsätze und konsolidierte Projektdokumentation.


Test- und Freigabenachweise: [ACCEPTANCE.md](docs/ACCEPTANCE.md).
