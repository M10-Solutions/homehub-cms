---
id: p_cea3a8df1a45518ebc7ed42d9c188a1b
date-created: '2026-11-28T12:04:05+01:00'
date-modified: '2026-11-29T15:13:49+01:00'
visibility: all
allowed_roles: {  }
allowed_users: {  }
title: Markdown-Kurzanleitung
description: 'Die wichtigsten Formatierungen auf einen Blick.'
labels:
  - Hilfe
  - Markdown
order: 30
published: true
nav: true
---

# Markdown-Kurzanleitung

Die wichtigsten Formatierungen auf einen Blick.

Markdown ist ein einfacher Text mit Formatierungszeichen, welche zur Darstellung deines Artikels verwendet wird. Du kannst dich so voll auf deinen Artikel konzentieren, alles andere übernimmt *HomeHub* für dich. Nachfolgend findest du die häufigsten verwendeten Notationen.

> [!TIP]
> Nutze jeweils die Seitenvorschau, um das Ergebnis zu überprüfen.

## Überschriftenstile

Folgende Überschriftenstile kannst du zur Strukturierung deiner Artikel verwenden.

> # Titel H1
> ## Titel H2
> ### Titel H3
> #### Titel H4

> [!NOTE]
> Der Stil H1 wird durch den regulären Seitentitel verwendet. Verwende in deinem Text die Styles ab H2, damit deine Seitengliederung, zum Beispiel in einem Export, korrekt wiedergegeben wird.

## Textformatierungen

Folgende Textstile kannst du verwenden und damit deinen Text hervorheben und übersichtlicher gestalten.

| Eingabe               | Ergebnis            |
| --------------------- | ------------------- |
| `**fett**`            | **fett**            |
| `*kursiv*`            | *kursiv*            |
| `~~durchgestrichen~~` | ~~durchgestrichen~~ |

## Textausrichtung

Ein Textabschnitt lässt sich mit der `:::` Blockanweisung ausrichten. Die Ausrichtung gilt immer für einen ganzen Absatz. Folgende Ausrichtungsarten kannst du verwenden.

| Anweisung     | Ausrichtung                |
| ------------- | -------------------------- |
| `::: left`    | Links ausgerichteter Text  |
| `::: center`  | Zentrierter Text           |
| `::: right`   | Rechts ausgerichteter Text |
| `::: justify` | Blocktext                  |

Nachfolgend findest du ein Beispiel einer Anweisung für einen zentrierten Textabschnitt.

```
::: center
Dies ist eine Blockanweisung für einen zentrierten Textabschnitt.
:::
```

> [!IMPORTANT]
> Bitte beachte, dass der Markdown-Standard keine Absatzausrichtung kennt und andere Editoren diese evt. nicht korrekt anzeigen können.

## Listen

Folgende Listenarten kannst du in deinen Artikeln verwenden, welche automatisch formatiert werden. Listen können beliebig kombiniert und verschachtelt werden.

| Anweisung       | Beschreibung             |
| --------------- | ------------------------ |
| `- Eintrag`     | Normale Liste            |
| `1. Eintrag`    | Nummerierte Liste        |
| `- [ ] Eintrag` | Offene Aufgabe           |
| `- [x] Eintrag` | Erledigte Aufgabe        |

Nachfolgend ist ein Beispiel einer kombinierten Liste wiedergegeben:

```
- Eintrag 1
  - [x] Erledigte Aufgabe 1
  - [ ] Offene Aufgabe 2
- Eintrag 2
  1. Nummerierter Eintrag 1
  2. Nummerierter Eintrag 2
- ...
```

## Code & Codeblock

Code-Abschnitte werden mit Backtick-Zeichen formatiert. Einzelne Backticks kennzeichnen Inline-`Code`. Ein Codeblock beginnt und endet mit drei Backticks (` ``` `).

```php
<?php
  phpinfo();
?>
```

> [!TIP]
> Das Syntax-Highlighting kann durch die Angabe einer Sprachkennung für einen Codeblock aktiviert werden. Mit der Prism.js-Bibliothek unterstützt HomeHub unter anderem PHP, Python, JavaScript und HTML.

## Links

Du kannst in deinem Artikel Seiten und Bilder verlinken. Am einfachsten geht die Verlinkung, wenn du die integrierte Medienbibliothek oder Seitenverwaltung von *HomeHub* verwendest. Externe Seiten und Bilder kannst du wie folgt einbinden:

```
[Linktext](http://example.org)
![Bildbeschreibung](http://example.org/picture.jpg)
```

## Zitate und Hinweise

Ein normales Zitat beginnt mit `>`. Für besondere Hinweise kann in der ersten Zeile zusätzlich ein GitHub-Alert-Marker verwendet werden, der entsprechend formatiert wird.

```markdown
> [!TIP]
> Nutze die Vorschau vor dem Speichern.
```

> Das ist ein normales Zitat.

> [!NOTE]
> Ergänzende Information.

> [!TIP]
> Nutze die Vorschau vor dem Speichern.

> [!IMPORTANT]
> Wichtige Information.

> [!WARNING]
> Prüfe die Einstellungen vor einer Änderung.

> [!CAUTION]
> Endgültig gelöschte Inhalte können nicht wiederhergestellt werden.

> [!IMPORTANT]
> Bitte beachte, dass der Markdown-Standard keine Alert-Marker kennt und andere Editoren diese evt. nicht korrekt anzeigen können.

## Weiterführendes

- [Markdown Guide](https://www.markdownguide.org)

::: right
[Weiter zu Medien & Verlinkungen →](/page.php?id=p_2923993c7d2b5b6899e08c2252a8b16d)
:::