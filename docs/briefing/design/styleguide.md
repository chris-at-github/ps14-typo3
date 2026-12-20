# Styleguide für den Entwurf

Gilt für alle Entwürfe dieses Projekts. Die Werte (Farben, Schriftgrößen,
Abstände, Radien) stehen in der beigefügten Datei `_root.scss`. Diese Datei
erklärt, wie sie zu verwenden sind. Bei Abweichungen gilt `_root.scss`.

## Spielraum

- **Fest:** Farben, Schrift, Schriftgrößen, Abstände und Radien aus
  `_root.scss`. Keine eigenen Werte erfinden.
- **Frei:** Layout, Komposition, Bildsprache, Gewichtung von Flächen, Wahl der
  Themes je Bereich, neue Module und Komponenten.
- **Ausdrücklich erwünscht:** eigene Inhaltselemente, wo die vorhandenen nicht
  passen, weitere Laufweiten für Sections (z. B. breit, volle Breite) und
  weitere Hintergründe als neue Themes (z. B. in der Akzentfarbe).
  Neue Elemente, Laufweiten und Themes am Ende des Entwurfs kurz auflisten.

## Umfang des Entwurfs

Der erste Entwurf umfasst nur zwei Seiten:

- **Startseite:** Einstieg, Schwerpunkte und Wege zu den wichtigsten Inhalten.
- **Unterseite:** eine typische Inhaltsseite mit einer sinnvollen Auswahl an
  Beispielmodulen und echten Inhalten. Nicht alle Inhaltselemente unten
  zeigen, sondern die, die für das Projekt typisch sind.

Komponenten, Module und weitere Seiten folgen in späteren Schritten, wenn
diese beiden Seiten verfeinert sind.

Mögliche Inhaltselemente (Auswahl für die Unterseite):

- Seitentitel mit Einleitung
- Fließtext mit Zwischenüberschriften, Listen, Tabelle und Zitat
- Text mit Bild (Bild links und rechts)
- Bild mit Bildunterschrift
- Spalten (zwei und drei Spalten)
- Accordion
- Teaser-Liste (Cards zu Unterseiten)
- Linkliste „Mehr zum Thema“ (Navigation mit Icon und Beschreibung)
- Call-to-Action mit Button
- Trenner
- Kontaktformular

Eigene Inhaltselemente dürfen ergänzt werden, wenn sie zum Projekt passen.

## Seitenaufbau

Jede Seite besteht aus Page > Section > Modul > Komponente:

- **Page:** Seitenrahmen mit Header, Hauptbereich und Footer. Der Header ist
  immer fixiert, der Inhalt beginnt mit einem festen Abstand darunter. Seine
  Höhe (`--page-header-height` in `_root.scss`) darf das Design anpassen,
  mobil und Desktop auch unterschiedlich.
- **Section:** seitenbreiter Bereich mit Abstand, Laufweite und Theme. Eine
  Seite ist eine Folge von Sections.
- **Modul:** ein Inhaltsblock mit eigenem Layout, z. B. Intro, Text mit Bild,
  Teaser-Liste.
- **Komponente:** wiederverwendbarer Baustein innerhalb von Modulen.

Vorhandene Komponenten (nutzen, wo sinnvoll; neue sind erlaubt): Button,
Icon-Button, Badge, Card, Bild mit Bildunterschrift, Überschrift, Link,
Fließtext, Accordion, Navigation (Linkliste, Listing mit Icon und
Beschreibung, Icon-Menü), Formularfelder (Textfeld, Textarea, Auswahl,
Checkbox, Radio, Upload, Datum).

## Variablen

| Ebene | Präfix | Inhalt |
|---|---|---|
| 1 Palette | `--color-*` | Rohwerte ohne Bedeutung |
| 2 Theme | `--theme-*` | Bedeutung (Hintergrund, Text, Fläche, Hauptaktion) |
| 3 Komponente | z. B. `--button-*` | Werte, die sich je Variante oder Zustand ändern |

- Komponenten verwenden nur `--theme-*` Farben, nie `--color-*` direkt.
- Keine festen Farbwerte, Schriftgrößen oder Abstände in Komponenten.
- Neue globale Tokens nur für seitenweit einheitliche Werte. Werte einzelner
  Komponenten (Icon-Größen, z-index, Sonderfälle) bleiben in der Komponente.

## Themes

Ein Bereich bekommt ein Theme über das Attribut `data-theme`. Alles darin
übernimmt die Farben automatisch, auch Komponenten. Ohne Attribut gilt
`default`. Verfügbar: `default` (weiß), `muted` (grau hinterlegt, Cards
werden weiß), `dark` (dunkel). Weitere Themes für andere Hintergründe sind
erlaubt.

```html
<section data-theme="dark">
    <h2>Überschrift</h2>
    <button class="button button--primary" type="button">Anfragen</button>
</section>
```

| Variable | Verwendung |
|---|---|
| `--theme-background` | Hintergrund des Bereichs |
| `--theme-text` | Fließtext |
| `--theme-text-important` | Überschriften, wichtige Werte |
| `--theme-text-muted` | Nebeninformationen, Beschriftungen |
| `--theme-ruler` | Trennlinien |
| `--theme-outline` | Fokusrahmen, einzige Fokusfarbe |
| `--theme-surface` | Cards, Panels, Dialoge, Formularfelder ohne Rahmen |
| `--theme-neutral` | Gefüllte Flächen von Buttons, Badges, Icons |
| `--theme-subtle` | Hover-Hintergrund transparenter Elemente, Icon-Kacheln |
| `--theme-border` | Rahmen und Unterstreichungen von Bedienelementen, z. B. Formularfelder, Outline-Buttons, Links (nicht für Trennlinien: `--theme-ruler`) |
| `--theme-primary` | Hauptaktion |
| `--theme-primary-foreground` | Schrift und Icons auf Primary |
| `--theme-error` | Fehlermeldungen |

Zu `surface`, `neutral`, `subtle`, `border` und `primary` gibt es jeweils
eine Variante `-active` für Hover, Fokus und gedrückt. Ein neues Theme setzt
alle `--theme-*` Variablen und nie die Palette.

Abstufung der Flächen in jedem Theme: `surface` hebt sich sichtbar von
`background` ab (auf Weiß mindestens `neutral-100`); `subtle` und `neutral`
heben sich von `background` und `surface` ab.

Global (unabhängig vom Theme): `--color-overlay` für den Hintergrund hinter
Dialogen und Off-Canvas.

## Typografie

Schrift und Größen stehen in `_root.scss`. Größen sind fluid: Mobil-Wert bis
375 px Fensterbreite, Desktop-Wert ab 1200 px.

| Variable | Verwendung |
|---|---|
| `--display-1-font-size` | Seitentitel |
| `--display-2-font-size` | Abschnittsüberschrift |
| `--display-3-font-size` | Unterüberschrift |
| `--display-4-font-size` | Kleine Überschrift, Kartentitel |
| `--font-size-large` | Einleitungen, hervorgehobener Text |
| `--font-size-default` | Fließtext |
| `--font-size-small` | Hinweise, Metadaten, Tabellen |
| `--font-size-xsmall` | Kleingedrucktes, Badges, Bildnachweise |
| `--font-line-height` | Zeilenhöhe Fließtext |
| `--font-line-height-small` | Zeilenhöhe kurzer oder kleiner Texte: Navigation, Bildunterschriften |

Übergänge (Ein- und Ausblenden, Aufklappen) dauern `--transition-duration`;
bei reduzierter Bewegung ist der Wert `0s`.

## Abstände und Raster

- Abstände nur aus `--spacing-*`. Der Name entspricht dem Desktop-Wert, ab
  20 px wachsen sie fluid mit der Fensterbreite.
- Semantische Abstände bevorzugen, wenn sie passen: `--spacing-heading`,
  `--spacing-element`, `--spacing-block`, `--spacing-section`,
  `--spacing-grid`.
- Laufweite des Inhalts: `--container-width-default`, seitlicher Abstand
  `--container-spacing-x`. Weitere Laufweiten sind erlaubt und werden als
  eigene Variable benannt (z. B. `--container-width-wide`).
- Vertikaler Abstand von Sections: `--container-spacing-y-*`
  (`none`, `small`, `medium`, `large`, `huge`).

## Gestaltungsregeln

- Buttons und Container haben keinen Rahmen. Flächen werden über
  Hintergrundfarben und Themes getrennt.
- Pro Bereich höchstens eine Hauptaktion (Primary).
- Icons aus Lucide, Farbe `currentColor`.
- Jedes interaktive Element hat einen sichtbaren Hover- und Fokus-Zustand.
- Entwürfe bei 375 px und 1200 px Fensterbreite zeigen.

## Benennung

- Keine Abkürzungen: `button` statt `btn`, `background` statt `bg`.
- Größen:
  - Benannte Stufen `small`, `medium`, `default`, `large`, `huge` für
    Varianten und semantische Größen, z. B. `--font-size-small`,
    `--container-spacing-y-large`, `button--small`. Nicht jede Stufe muss es
    geben. Schriftgrößen haben zusätzlich `xsmall`.
  - Zahlen nur in zwei festen Skalen: `--spacing-*` (Zahl = Desktop-Wert in
    px) und `--display-*` (Zahl = Überschriftenebene, 1 = größte).
- Klassen nach BEM: Block `.card`, Element `.card__title`, Modifier
  `.card--highlight`.
- Variablen in der Reihenfolge Bereich, Eigenschaft, Zustand:
  `--button-interactive-background-color`.
