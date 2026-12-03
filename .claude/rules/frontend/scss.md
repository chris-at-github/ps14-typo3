---
paths:
  - "packages/*/Resources/Private/Assets/Scss/**/*.scss"
---

# SCSS

## Ordnerstruktur

Basispfad: `packages/ps14_site/Resources/Private/Assets/Scss/`

| Ordner | Inhalt |
|---|---|
| `bootstrap/` | Grunddefinitionen: Design-Tokens (`_root.scss`), Typografie (`_typography.scss`), Fonts, Normalize. **Nur nach Rückfrage ändern.** |
| `mixins/` | Gemeinsame Mixins (z. B. Richtext, Utilities) |
| `layout/` | Seitenlayout und Sections |
| `components/` | Komponenten, z. B. Buttons oder Cards |
| `modules/` | Module, z. B. Intro oder Feature |
| `archive/` | Alter Code, nur als Referenz lesen — nicht in den Build einbinden |

## Dateien

- Erstelle CSS-Code in SCSS.
- Benenne alle Dateien nach dem Muster `_dateiname.scss` mit eindeutigem
  Namen, z. B. `components/_button.scss`, `modules/_feature-cards.scss`.
- **PFLICHT:** Binde jede neue SCSS-Datei sofort in `site.scss` ein — im
  Bereich ihrer Art (Components, Layout, Modules) per `@use`, z. B.
  `@use "components/button";` oder `@use "modules/feature-cards";`. Dieser
  Schritt darf nicht ausgelassen werden.

## Allgemeine Regeln

- Erstelle Klassennamen im BEM-Style.
- Schreibe möglichst nativen CSS-Code und verwende möglichst wenige
  SCSS-Eigenschaften.
- Erstelle keine SCSS-Variablen.
- Erstelle keine neuen SCSS-Mixins; verwende die bestehenden (siehe unten).
- Verwende keine CSS-Frameworks.
- Ein BEM-Block darf nie Außenabstand (`margin`) haben.
- Verwende für gruppierte Darstellungen `display: flex;` oder `display: grid;`
  und definiere Abstände mit `gap`, nicht mit `margin`.
- Platziere Grid-Elemente über benannte Bereiche (`grid-template-areas` am
  Container, `grid-area` am Element). Verzichte möglichst auf numerische
  Linien- und Span-Angaben wie `grid-row: 1 / span 2;` — sie sind schwer
  lesbar.
- **PFLICHT:** Übernimm auch spezielle CSS-Eigenschaften aus dem Design
  vollständig. Lasse keine Eigenschaft aus, auch wenn sie unbekannt oder
  ungewöhnlich erscheint (z. B. `text-decoration-thickness`,
  `text-underline-offset`, `text-underline-position`,
  `text-decoration-skip-ink`, `letter-spacing`, `backdrop-filter`).

## Design-Tokens

- **PFLICHT:** Verwende für alle Farb-, Schrift-, Spacing- und Radius-Werte
  die CSS-Variablen aus `bootstrap/_root.scss`. Prüfe vor einer neuen
  Variable, ob es sie dort schon gibt.
- Hardcodierte Werte wie `#0f4058` oder `20px` sind nur erlaubt, wenn es keine
  CSS-Variable dafür gibt.

### Ebenen

| Ebene | Präfix | Inhalt | Wo |
|---|---|---|---|
| 1 Palette | `--color-*` | Rohwerte ohne Bedeutung | `bootstrap/_root.scss`, `:root` |
| 2 Theme | `--theme-*` | Bedeutung (Hintergrund, Text, Fläche, Hauptaktion) | `bootstrap/_root.scss`, je Theme |
| 3 Komponente | z. B. `--button-*` | Nur Werte, die sich je Variante oder Zustand ändern | Komponentendatei, auf der Komponente selbst |

- Komponenten verwenden für Farben nur `--theme-*`, nie die Palette
  (`--color-*`) direkt.
- Komponentenvariablen (`--<block>-*`) nur für Werte, die sich je Variante
  oder Zustand ändern. Definiere sie auf dem Block selbst (`.button { … }`),
  nicht auf `:root`, mit Standardwert aus `--theme-*` — nur so übernehmen sie
  das Theme des umgebenden Bereichs.
- Varianten (Modifier) setzen nur Komponentenvariablen neu, keine
  Eigenschaften.
- Kontexte wie Header oder Footer setzen nur Komponentenvariablen und greifen
  nie in die Komponente hinein.
- Komponenten mit vielen Kontexten (z. B. `navigation-item` in Footer,
  Meta-Menü, Off-Canvas, Hauptnavigation): Deklariere die Farbvariablen nicht
  auf dem Block, sondern lies sie mit Fallback aus dem Theme, z. B.
  `color: var(--navigation-item-font-color, var(--theme-text));`. Auf dem
  Block deklarierte Variablen kann kein Vorfahre überschreiben — mit dem
  Fallback-Muster setzt jeder Kontext die Variable auf einem beliebigen
  Vorfahren und nur dort, wo er vom Theme abweicht. Liste die Variablen mit
  ihren Fallbacks als Kommentar am Anfang der Komponentendatei.

### Theme-Variablen

| Variable | Verwendung |
|---|---|
| `--theme-background` | Hintergrund des Bereichs |
| `--theme-surface` | Flächen: Cards, Panels, Dialoge |
| `--theme-neutral` / `--theme-neutral-active` | Graue Flächen: gefüllte Buttons, Badges, Eingabefelder, Kacheln |
| `--theme-subtle` / `--theme-subtle-active` | Dezente Flächen, eine Stufe heller als neutral: Hover transparenter Elemente, Icon-Kacheln |
| `--theme-text` | Fließtext |
| `--theme-text-important` | Überschriften, wichtige Werte |
| `--theme-text-muted` | Nebeninformationen, Beschriftungen |
| `--theme-ruler` | Trennlinien, dekorative Rahmen |
| `--theme-border` / `--theme-border-active` | Rahmen von Bedienelementen (Formularfelder, Outline-Buttons), Linkunterstreichung |
| `--theme-outline` | Fokusrahmen |
| `--theme-primary` / `--theme-primary-active` | Hauptaktion, Akzentfarbe (auch für Text) |
| `--theme-primary-foreground` | Schrift und Icons auf Primary |
| `--theme-error` | Fehlermeldungen und -rahmen |

- `--theme-neutral` ist eine Bedeutung (graue Fläche), nicht die Palette
  `--color-neutral-*`.
- Schrift und Icons auf `--theme-neutral` verwenden `--theme-text` bzw.
  `--theme-text-important`.
- Invertierte Flächen (z. B. Hover von `button--default`, gewählte
  Checkbox): Fläche `--theme-text-important`, Schrift `--theme-background`.
- Hellgraue Bereiche (z. B. Footer) erhalten `data-theme="muted"` statt einer
  eigenen Hintergrundfarbe.

- Themes: `default`, `muted`, `dark`. Ein Bereich erhält ein Theme über das
  Attribut `data-theme` (nicht über Klassen); ohne Attribut gilt `default`.
  Alles darin übernimmt die Werte automatisch.
- Ein Theme setzt nur `--theme-*` Variablen, nie die Palette. Ein neues Theme
  ist ein Mixin `theme-<name>` in `bootstrap/_root.scss`, das alle
  `--theme-*` Variablen setzt, plus ein Selektor `[data-theme="<name>"]`.
- `--theme-neutral` muss sich von `--theme-background` und `--theme-surface`
  abheben, damit gefüllte Buttons auch auf Cards sichtbar sind.
- `--theme-subtle` muss sich von `--theme-background` abheben.

### Schrift, Abstände, Radien

- Schriftgrößen: `--font-size-small`, `--font-size-default`,
  `--font-size-large`, Überschriften `--display-1-font-size` bis
  `--display-4-font-size`; Schnitte `--font-weight-*`. Die Größen sind fluid
  (375px → 1200px Viewport).
- Abstände: `--spacing-<px>`, benannt nach dem Desktop-Wert; ab 20px wachsen
  sie fluid. Semantische Abstände (`--spacing-heading`, `--spacing-element`,
  `--spacing-block`, `--spacing-section`, `--spacing-grid`) bevorzugen, wenn
  sie passen.
- Verwende eine Spacing-Variable nur, wenn sie dem Wert aus dem Design
  (Desktop) exakt entspricht. Gibt es keinen exakten Treffer, verwende den
  Rohwert (z. B. `gap: 15px`) — erfinde keine Variable.
- Radien: `--border-radius-small`, `--border-radius-default`.

### Benennung

- Keine Abkürzungen: `button` statt `btn`, `background` statt `bg`, `small`
  statt `sm`.
- Größenbezeichnungen: `small`, `medium`, `default`, `large`, `huge`.
- Reihenfolge Bereich, Eigenschaft, Zustand: `--button-background-active`,
  `--theme-primary-foreground`.
- Zustände: `-active` für Hover, Focus-Visible und gedrückt gemeinsam;
  `-foreground` für Schrift und Icons auf einer Fläche.
- Palettenstufen als Zahlen (`--color-neutral-200`).

## Fokus-Outline

- Setze einen einheitlichen Fokus-Outline in den Komponenten ein.
- Setze ihn nicht global, sondern nur in den Komponenten, die einen Fokus
  erhalten können (z. B. Links, Buttons, Cards).
- Verwende für die Outline die Variable `var(--theme-outline)`.
- Details zu Hover-, Fokus- und Disabled-Zuständen:
  [interaction-states.md](interaction-states.md).
