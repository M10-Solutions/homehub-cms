# HomeHub CMS – Backlog

Offene, nicht beauftragte Anforderungen. Priorität H/M/N und Aufwand sind qualitative Vorschläge. Architekturgrundsätze siehe ARCHITECTURE.md.

## Seiten und Struktur

| ID | Idee | Nutzen / Umfang | Prio | Aufwand | Risiken / Abgrenzung |
|---|---|---|---|---|---|
| IDEA-01 | Seitenhistorie | Frühere Stände anzeigen, vergleichen und wiederherstellen | H | M–H | Speicherbedarf, Aufbewahrung, Rechte, Restore mit gleicher ID |
| IDEA-05 | Seitenvorlagen | Wiederkehrende Markdown-Strukturen | M | N–M | Keine kopierten IDs oder ungewollten Freigaben |
| IDEA-10 | Seiten per Drag-and-drop verschieben | Seiten direkt im Navigationsbaum reorganisieren | M | M–H | Rechte, Kollisionen, Vererbung, Bestätigung, stabile IDs |

### IDEA-10 – Drag-and-drop im Seitenbaum
Ziel: Admin kann eine Seite auf einen zulässigen Zielordner ziehen, statt den bestehenden Move-Dialog manuell zu bedienen. Variante für Umsortierung unter Geschwistern separat entscheiden; keine implizite Änderung der Sortierreihenfolge. Bestehender Move-Dialog bleibt als Tastatur-/Touch-Alternative erhalten. Vor dem Commit Zielpfad und mögliche Änderung geerbter Leserechte anzeigen, Bestätigung und Abbruch anbieten. Vorhandene serverseitige Move-Operation, Rollen-/CSRF-Prüfung, Revisionskontrolle, Sperre und Pfadvalidierung wiederverwenden. Keine Überschreibung, keine ungültigen Ziele, keine unbeabsichtigte Verschiebung eines gesamten Kapitels; Semantik von Unterseiten ausdrücklich spezifizieren. ID-Links und Medienreferenzen bleiben erhalten, Legacy-Pfadlinks können wie bisher brechen. Bei Fehler Baum aus Serverzustand aktualisieren; keine vorgetäuschte Erfolgsmeldung. Tests für Admin/Editor/Reader, Kollisionen, veraltete Revision, Abbruch, geerbte Rechte, Tastatur und schmale Ansichten. Noch nicht implementiert.

## Navigation und persönliche Einstellungen

| ID | Idee | Nutzen / Umfang | Prio | Aufwand | Risiken / Abgrenzung |
|---|---|---|---|---|---|
| IDEA-04 | Backlinks | Eingehende Seitenlinks anzeigen | M | M | Nur lesbare Seiten anzeigen; Legacy-Links berücksichtigen |
| IDEA-06 | Inhaltsverzeichnis | Sprunglinks aus Überschriften für lange Seiten | M | N–M | Eindeutige Anker, Vorschau und Export abgrenzen |
| IDEA-07 | Favoriten | Schnellzugriff auf häufig verwendete Seiten | N | N–M | Stabile IDs, aktuelle Rechte, Speicherung festlegen |
| IDEA-08 | Zuletzt besuchte Seiten | Persönlicher Navigationsverlauf | N | N–M | Datenschutz, Löschung, aktuelle Rechte |
| IDEA-09 | Benutzereinstellungen | Theme und weitere Präferenzen pro Konto | N | M | Browserpräferenz/Migration, Verhalten ohne Login |
| IDEA-24 | Einzeilige Darstellung von Seitentiteln | Automatische Zeilenumbrüche bei langen Seitentiteln verhindern | M | N | Responsive Darstellung; vollständiger Titel bleibt erhalten; keine Kollision mit Tool-Buttons; diese bleiben sichtbar und bedienbar; zurückgestellt |

### IDEA-24 – Einzeilige Darstellung von Seitentiteln
Beobachtung des Betreibers: Längere Seitentitel werden unschön umgebrochen. Ziel: Seitentitel grundsätzlich einzeilig darstellen, ohne automatische Zeilenumbrüche. Auch bei schmalen Ansichten dürfen andere Bedienelemente nicht verdrängt werden. Der Seitentitel darf nicht mit den Tool-Buttons kollidieren oder diese überdecken; die Tool-Buttons bleiben vollständig sichtbar und bedienbar. Bei Platzmangel hat deren Bedienbarkeit Vorrang vor der vollständigen optischen Darstellung des Titels. Gespeicherte Titel bleiben vollständig und unverändert. Bei Beauftragung den genauen Anzeigebereich und die Darstellung bei Platzmangel klären; optische Kürzung mit Auslassungspunkten bei weiterhin zugänglichem vollständigem Titel als Vorschlag prüfen. Responsive Darstellung testen. Zurückgestellt; nicht beauftragt oder implementiert.

Zurückgestellt auf Betreiberwunsch; nicht beauftragt.

## Administration

| ID | Idee | Nutzen / Umfang | Prio | Aufwand | Risiken / Abgrenzung |
|---|---|---|---|---|---|
| IDEA-34 | Individuelle UI-Gestaltung (Custom Branding) | Farben, Anwendungstitel und Logo durch Administrator frei definierbar | N | M | Light-/Dark-Mode, Kontrast, sichere Logo-Verarbeitung, Standarddesign |

### IDEA-34 – Individuelle UI-Gestaltung (Custom Branding)
Ziel: Administratoren können Farben der Benutzeroberfläche, Anwendungstitel und Logo individuell definieren. Zentrale Konfiguration im Administrationsbereich vorsehen. Light- und Dark-Mode, Lesbarkeit und Kontraste, sichere Logo-Verarbeitung sowie Rückkehr zum HomeHub-Standarddesign bei Beauftragung spezifizieren. Kein komplexer Theme-Editor oder frei definierbares CSS vorgesehen. Priorität niedrig; Aufwand vorläufig mittel; Zielrelease offen. Nicht beauftragt oder implementiert.

## Mehrsprachigkeit

| ID | Idee | Nutzen / Umfang | Prio | Aufwand | Risiken / Abgrenzung |
|---|---|---|---|---|---|
| IDEA-29 | Mehrsprachige Benutzeroberfläche | Umschaltbare UI-Sprache | M | H | Vollständigkeit der Übersetzungen, Sprachpräferenz, Exportsprache |

### IDEA-29 – Mehrsprachige Benutzeroberfläche
Ziel: Benutzer können die Sprache der Oberfläche umschalten. Als initiale Sprachen Deutsch und Englisch prüfen. Übersetzungstexte zentral verwalten; Menüs, Dialoge, Tooltips, Systemmeldungen und Alert-Bezeichnungen berücksichtigen. Speicherung der Sprachpräferenz, Standard- und Fallback-Sprache, Verhalten ohne Login sowie Sprache der Dokumentexporte bei Beauftragung festlegen. Überschneidung mit IDEA-09 berücksichtigen. Keine automatische Übersetzung von Seiteninhalten. Schlanke native Umsetzung ohne zusätzliches Übersetzungsframework bevorzugen. Nicht beauftragt oder implementiert.

## Editor und Medien

| ID | Idee | Nutzen / Umfang | Prio | Aufwand | Risiken / Abgrenzung |
|---|---|---|---|---|---|
| IDEA-11 / MEDIA-005 | Bilder direkt im Editor einfügen (Drop/Paste) | Weniger Bedienwege | M | M | Uploadvalidierung, Ordnerwahl, Dateilimits |
| IDEA-14 | Vollbildeditor | Mehr Platz für umfangreiche Markdown-Bearbeitung | N | M | Fokus, mobile Ansichten und bestehende Sperrverwaltung berücksichtigen |
| IDEA-15 | Alternative Positionen der Editor-Aktionsleiste | Wahlweise untere oder doppelte Aktionsleiste | N | N–M | Keine verdeckten Inhalte, mobile Bedienbarkeit |
| IDEA-16 | Erweiterte Editor-Vorschau | Verbesserte Navigation und Darstellung bei langen Inhalten | N | M | Preview/Markdown-Semantik und Performance erhalten |
| IDEA-26 | Rahmenlose Tabellen ohne Kopfzeile | Flexible Anordnung von Bildern, Icons und Text nebeneinander | N | M | Spaltenbreiten, mobile Darstellung, PDF-/ODT-Export, bestehende Tabellen unverändert |

### IDEA-26 – Rahmenlose Tabellen ohne Kopfzeile
Ziel: Bilder und Text sowie weitere Inhalte nebeneinander anordnen, ohne sichtbare Tabellenrahmen, Hintergrundfarbe oder obligatorische sichtbare Kopfzeile. Bestehende Markdown-Tabellen unverändert lassen. Eine explizite Markdown-Erweiterung (z. B. `::: borderless`) prüfen; Syntax und Umgang mit leeren bzw. vorhandenen Kopfzeilen erst bei Beauftragung festlegen. Bildbreitensteuerung, kompakte Icon-Spalten, vertikale Ausrichtung und mobile Lesbarkeit berücksichtigen. Darstellung in Seitenansicht, Editor-Vorschau, PDF und ODT prüfen. Keine Freigabe beliebigen HTMLs; bestehende Medien- und Sicherheitsregeln erhalten. Zurückgestellt nach IDEA-27 (Alerts decken einen wesentlichen Anwendungsfall ab); nicht beauftragt oder implementiert.

## Schlagwörter und Suche

| ID | Idee | Nutzen / Umfang | Prio | Aufwand | Risiken / Abgrenzung |
|---|---|---|---|---|---|
| IDEA-12 / TAG-005 | Tags zusammenführen | Katalogpflege bei Dubletten | N | M–H | Atomare Zuordnungsbereinigung, Backup |
| IDEA-13 | Suchindex | Schnellere Suche bei grossen Beständen | N | M–H | Nur bei gemessenem Bedarf; Aktualität und ACL |

## Systemintegrität

| ID | Idee | Nutzen / Umfang | Prio | Aufwand | Risiken / Abgrenzung |
|---|---|---|---|---|---|
| IDEA-03 | Systemintegritätsprüfung | Offline-/Admin-Prüfung defekter Links, IDs, verwaister Medien | H | M | Zunächst nur lesend; keine automatische Löschung; kein produktiver Usage-Scanner |

## Sicherheit

| ID | Idee | Nutzen / Umfang | Prio | Aufwand | Risiken / Abgrenzung |
|---|---|---|---|---|---|
| IDEA-28 | Automatisches Logout bei Inaktivität | Automatische Abmeldung nach X Minuten Inaktivität | H | M | Serverseitiger Timeout, ungespeicherte Änderungen, Editor-Sperren, mehrere Tabs |

### IDEA-28 – Automatisches Logout bei Inaktivität
Ziel: Angemeldete Benutzer nach einer konfigurierbaren Inaktivitätsdauer automatisch abmelden. Zentrale Konfiguration durch den Administrator und serverseitige Durchsetzung für alle angemeldeten Rollen vorsehen. Definition von Aktivität, Standardwert, zulässige Werte, Warnhinweis vor Ablauf, Umgang mit ungespeicherten Änderungen, Editor-Sperren und mehreren Tabs bei Beauftragung spezifizieren. Automatische Hintergrundanfragen dürfen den Timeout nicht unbeabsichtigt verhindern. Keine Abschwächung bestehender Sitzungs- und Berechtigungsprüfungen. Nicht beauftragt oder implementiert.

Individuelle Medien-ACLs können später separat spezifiziert werden. Globale Bibliotheksrechte gemäss SPEC-ADMIN.md bleiben bestehen; keine Umsetzung beauftragt.
