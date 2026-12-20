# Briefing: Entwurf für die Umsetzung verfeinern

<!--
Schritt 2. Gilt für alle Projekte, auf dem Kundenbranch nicht ändern.
Abgeleitet aus .claude/rules/frontend/ (html-bem.md, hierarchy.md, scss.md,
interaction-states.md, svg.md, javascript.md, components/*.md). Bei Änderungen
an diesen Regeln diese Datei mitziehen.

Den Export für Claude Design (im selben Projekt wie Schritt 1) erstellt der
Skill preparing-design-briefings (Schritt 2). In Schritt 3 (weitere
Seitenentwürfe) wird diese Datei erneut beigefügt.
-->

Der Entwurf aus Schritt 1 wird jetzt so verfeinert, dass HTML und SCSS fast
unverändert in ein CMS übernommen werden können. Gestaltung und Inhalte bleiben,
geändert werden Markup, Klassen und CSS nach den Regeln unten.

## Ergebnis

- Statisches HTML je Modul.
- Eine SCSS-Datei je Komponente und je Modul, benannt nach dem Block
  (`button.scss`, `feature-cards.scss`).
- Eine Übersichtsseite mit allen Modulen, jeweils allen Varianten und allen
  Zuständen (Hover, Fokus, Disabled, offen/geschlossen).
- Jedes Modul bei 375 px und 1200 px Fensterbreite.
- Eine Liste der neuen Komponenten, Module, Modifier, Laufweiten und Themes.
- Die Höhe des fixierten Headers mobil und ab Desktop in rem
  (`--page-header-height`), auch wenn sie unverändert bleibt.

## Seitenaufbau

Jede Seite besteht aus Page > Section > Modul > Komponente.

```html
<body class="page">
    <div class="page__header"><!-- Logo, Navigation --></div>
    <main class="page__main">
        <section class="section section--outer" data-theme="muted">
            <div class="section__inner">
                <!-- Module -->
            </div>
        </section>
    </main>
    <div class="page__footer"><!-- Footer-Navigation, Copyright --></div>
</body>
```

- **Section:** seitenbreiter Bereich. Sections auf oberster Ebene erhalten
  `section--outer`. Laufweite und seitlicher Abstand sind vorgegeben
  (`--container-width-default`, `--container-spacing-x`), der vertikale
  Abstand kommt aus `--container-spacing-y-*`. Sections haben keine eigenen
  Abstände oder Blöcke auf `.section`/`.section__inner` und stylen nie ihren
  Inhalt. Weitere Laufweiten aus dem Entwurf als Variable
  `--container-width-<name>` plus Modifier `section--layout-<name>`, der nur
  `max-width` von `.section__inner` setzt; in der Liste der Neuerungen
  aufführen.
- **Theme:** Farbe eines Bereichs nur über `data-theme` (`default`, `muted`,
  `dark`), nie über Klassen oder Farben im Modul. Hellgraue Bereiche sind
  `data-theme="muted"`. Weitere Hintergründe aus dem Entwurf werden neue
  Themes (siehe Farben).
- **Modul:** ein Inhaltsblock mit eindeutigem Namen (z. B. `feature-cards`),
  direkt in `.section__inner`. Hintergrund- und Schriftfarbe kommen aus dem
  Theme und werden im Modul nicht neu gesetzt.
- **Komponente:** wiederverwendbarer Baustein in Modulen. Vorhandene
  Komponenten (siehe unten) verwenden statt neu bauen.

## HTML

- Klassen nach BEM: Block `.card`, Element `.card__title`, Modifier
  `.card--interactive`. Varianten und Farben immer als Modifier.
- Keine Utility-Klassen (`text-xl`, `mt-4`, `flex` usw.).
- Überschriften `<h1>`–`<h6>` in der richtigen Reihenfolge, ohne Stufe
  auszulassen. Styles immer über Klassen, nie auf dem H-Tag.
- Fließtext in einem `.richtext`-Container, einmal um den ganzen Text.
- Auflistungen von Komponenten als Liste; die Komponente sitzt im `<li>`,
  nie auf dem `<li>`:

  ```html
  <ul class="card-group">
      <li class="card-group__item"><!-- Card --></li>
      <li class="card-group__item"><!-- Card --></li>
  </ul>
  ```

- Anpassungen einer Komponente innerhalb eines Moduls über eine zusätzliche
  Elementklasse des Moduls (`button feature__link`), nie über
  Descendant-Selektoren (`.feature .button`). Weicht der Aufbau zu stark ab,
  nur das Modul-Element ohne Komponentenklasse verwenden.
- Bilder mit sprechenden Dateinamen (`contact-person.jpg`) und `alt`-Text.

## Icons

- Icons aus [Lucide](https://lucide.dev/icons/), Code unverändert
  (`viewBox="0 0 24 24"`, `fill="none"`, `stroke="currentColor"`,
  `stroke-width="2"`), ohne `width`, `height` und `class` von Lucide.
- Inline-SVG mit Klasse des Blocks (`button__icon`) und dem Dateinamen als
  Kommentar davor: `<!-- arrow-right.svg -->`.
- Farbe über `currentColor`, nie feste Farben im SVG.
- Dekorative Icons `aria-hidden="true"`. Trägt ein Icon allein die Bedeutung,
  braucht das umgebende Element ein `aria-label`.
- Größe in `rem`.

## CSS

- SCSS mit möglichst nativem CSS: keine SCSS-Variablen, keine Mixins, keine
  Frameworks.
- Ein Block hat nie Außenabstand (`margin`). Abstände zwischen Elementen über
  `display: flex` oder `display: grid` mit `gap`.
- Grid-Elemente über benannte Bereiche platzieren (`grid-template-areas`,
  `grid-area`), nicht über Linien und Spans.
- Alle Farben, Schriften, Abstände und Radien aus `_root.scss`. Eine
  Spacing-Variable nur, wenn sie exakt passt; sonst der Rohwert
  (`gap: 15px`), keine neue Variable erfinden.
- Besondere CSS-Eigenschaften vollständig angeben (z. B.
  `text-underline-offset`, `letter-spacing`, `backdrop-filter`).
- Keine `em`-Werte; Größen und Abstände in `rem` oder `px`.
- Keine browserspezifischen Sonderregeln.

### Variablen

| Ebene | Präfix | Wo |
|---|---|---|
| 1 Palette | `--color-*` | Nur in `_root.scss`, nie in Komponenten |
| 2 Theme | `--theme-*` | Farben aller Komponenten und Module |
| 3 Komponente | `--<block>-*` | Nur Werte, die sich je Einsatz, Variante, Zustand oder Media Query ändern |

- Eine Komponentenvariable nur für eine Eigenschaft, die sich ändert: je nach
  Einsatz (z. B. im Header oder Footer), je Variante, je Zustand (z. B.
  Hover) oder per Media Query. Alle anderen Eigenschaften erhalten feste
  Werte direkt in der Regel.

- Komponentenvariablen auf dem Block selbst definieren (`.button { … }`), mit
  Standardwert aus `--theme-*`.
- Modifier setzen nur Komponentenvariablen neu, keine Eigenschaften.
- Kontexte (Header, Footer) setzen nur Komponentenvariablen und greifen nie in
  die Komponente hinein.
- Komponenten in vielen Kontexten (z. B. Navigationseinträge) lesen ihre
  Farben mit Fallback, statt sie zu deklarieren:
  `color: var(--navigation-item-font-color, var(--theme-text));`.

### Theme-Variablen

| Variable | Verwendung |
|---|---|
| `--theme-background` | Hintergrund des Bereichs |
| `--theme-surface` / `-active` | Cards, Panels, Dialoge, Formularfelder ohne Rahmen |
| `--theme-neutral` / `-active` | Graue Flächen: gefüllte Buttons, Badges, Kacheln |
| `--theme-subtle` / `-active` | Hover transparenter Elemente, Icon-Kacheln |
| `--theme-text` | Fließtext |
| `--theme-text-important` | Überschriften, wichtige Werte |
| `--theme-text-muted` | Nebeninformationen, Beschriftungen |
| `--theme-ruler` | Trennlinien, dekorative Rahmen |
| `--theme-border` / `-active` | Rahmen und Unterstreichungen von Bedienelementen, z. B. Formularfelder, Outline-Buttons, Links (nicht für Trennlinien: `--theme-ruler`) |
| `--theme-outline` | Fokusrahmen |
| `--theme-primary` / `-active` | Hauptaktion, Akzentfarbe |
| `--theme-primary-foreground` | Schrift und Icons auf Primary |
| `--theme-error` | Fehlermeldungen und -rahmen |

- Invertierte Flächen (z. B. Hover eines Default-Buttons): Fläche
  `--theme-text-important`, Schrift `--theme-background`.
- Ein neues Theme setzt alle `--theme-*` Variablen; in der Liste der
  Neuerungen aufführen.

### Benennung

- Keine Abkürzungen: `button` statt `btn`, `background` statt `bg`.
- Größen:
  - Benannte Stufen `small`, `medium`, `default`, `large`, `huge` für
    Varianten und semantische Größen, z. B. `--font-size-small`,
    `--container-spacing-y-large`, `button--small`. Nicht jede Stufe muss es
    geben. Schriftgrößen haben zusätzlich `xsmall`.
  - Zahlen nur in zwei festen Skalen: `--spacing-*` (Zahl = Desktop-Wert in
    px) und `--display-*` (Zahl = Überschriftenebene, 1 = größte).
- Variablen: Bereich, Eigenschaft, Zustand
  (`--button-interactive-background-color`).
- `-active` steht für Hover, Focus-Visible und gedrückt gemeinsam;
  `-foreground` für Schrift und Icons auf einer Fläche.

## Zustände

Gilt für jedes interaktive Element (Links, Buttons, interaktive Badges,
verlinkte Cards, Navigationslinks).

- **Hover:** für jede Variante, mit deutlich sichtbarer Änderung und
  ausreichend Kontrast. Transparente Elemente erhalten `--theme-subtle` als
  Hintergrund, gefüllte wechseln von `--theme-neutral` auf
  `--theme-neutral-active`. Nur Eigenschaften setzen, die sich ändern.
- **Fokus** (`:focus-visible`): übernimmt den Hover-Style vollständig, dazu
  eine Outline in `--theme-outline`. Nur an fokussierbaren Komponenten, nicht
  global.
- **Disabled:** für Buttons und Badges, gern gemeinsam für alle Varianten.

### Aufklappen, Menüs, Overlays

Das JavaScript wird bei der Umsetzung geschrieben. Der Entwurf zeigt alle
Zustände und verwendet dafür diese Klassen und Attribute:

| Zustand | Markup |
|---|---|
| geschlossen | Container mit Attribut `hidden`, Toggle `aria-expanded="false"` |
| öffnet | Block mit Klasse `is--activate` |
| offen | Block mit Klasse `is--active`, Toggle `aria-expanded="true"` |
| schließt | Block mit Klasse `is--deactivate` |

- Der Toggle ist ein `<button>` mit `aria-controls` auf den Container.
- Animationen über `transition` mit der Dauer als Variable
  `--<block>-transition-duration`; bei `prefers-reduced-motion: reduce` auf
  `0s`.
- Overlays (Off-Canvas, Modal): Close-Button im Overlay, Inhalt dahinter bei
  offenem Overlay nicht erreichbar.
- Ohne JavaScript muss der Inhalt lesbar bleiben: Toggle und Overlay-Elemente
  hängen an der Klasse `is--initialized` am Block.

## Komponenten

Vorhandene Komponenten mit festem Markup. Neue Modifier und zusätzliche
Elemente sind erlaubt; weicht der Aufbau stark ab, einen eigenen Block
anlegen und in der Liste der Neuerungen aufführen.

### Button

`<button>` oder `<a>`. Varianten als Modifier (`button--default`,
`button--primary`). Icon mit Text: `button--icon-prefix` bzw.
`button--icon-suffix`, Abstand per `gap`. Nur Icon: `button--icon` mit
`aria-label`. Ohne Rahmen im Design: `border: 0`.

```html
<a href="#" class="button button--primary button--icon-suffix">
    Termin anfragen
    <!-- arrow-right.svg -->
    <svg class="button__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
</a>

<button class="button button--default button--icon" type="button" aria-label="Schließen">
    <!-- x.svg -->
    <svg class="button__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
</button>
```

Mehrere Buttons: `ul.button-group > li.button-group__item > .button`.

### Link

Immer `<a class="link link--default">`, Regeln nur über `.link`, nie auf
`a`. Erbt die Schrift, ist unterstrichen. Icon: `link--icon-prefix` bzw.
`link--icon-suffix`, SVG mit `link__icon`. Farben über `--link-color`,
`--link-color-hover`, `--link-decoration-color`,
`--link-decoration-color-hover`, `--link-icon-color`.

### Card

Nicht verlinkt `<div class="card">`, verlinkt
`<a class="card card--interactive">` ohne weitere Links oder Buttons darin.
Elemente sind optional, eigene dürfen ergänzt werden. Bild oder Icon im
`card__image` (`card__image--picture` bzw. `card__image--icon`), auch unter
dem Body möglich.

```html
<div class="card">
    <div class="card__image card__image--picture"><img src="team.jpg" alt="…"></div>
    <div class="card__body">
        <h3 class="card__title">Titel</h3>
        <div class="card__description richtext"><p>Text</p></div>
    </div>
    <div class="card__actions">
        <a href="#" class="button button--default card__action">Mehr erfahren</a>
    </div>
</div>
```

Mehrere Cards: `ul.card-group > li.card-group__item > .card`.

### Badge

`<span>` zur Anzeige, `<a>` als Link, `<button>` für eine Aktion (z. B.
Filter entfernen). Interaktive Badges (`<a>`, `<button>`) erhalten
`badge--interactive`, nur sie haben Hover und Fokus; auf `<span>` ist der
Modifier verboten. Basis `border: 0` und `background: transparent`, Farben
über Modifier (`badge--default`, `badge--primary`). Icon:
`badge--icon-prefix` bzw. `badge--icon-suffix`, SVG mit `badge__icon`.

```html
<span class="badge badge--default">Neu</span>
<a href="#" class="badge badge--interactive badge--primary">Kategorie</a>
```

Mehrere Badges: `ul.badge-group > li.badge-group__item > .badge`.

### Adresse

```html
<address class="address">
    <h3 class="address__title">Standort</h3>
    <div class="address__group">
        <div class="address__item">
            <div class="address__item-value">Musterstraße 1</div>
            <div class="address__item-value">12345 Musterstadt</div>
        </div>
        <a href="tel:+49123456789" class="address__item">
            <!-- phone.svg -->
            <svg class="address__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Telefon"><!-- … --></svg>
            0123 456789
        </a>
    </div>
</address>
```

Abstand der Einträge auf `address__group`, Icon und Text per `gap`.
Verlinkte Einträge mit Hover und Fokus. Mehrteilige Überschrift in
`address__header`.

### Navigation

Für Linklisten, Footer- und Meta-Navigation, „Mehr zum Thema“, Icon-Menüs.
Zwei Blöcke: `navigation` (Liste) und `navigation-item` (Eintrag).

```html
<nav class="navigation navigation--listing" aria-label="Mehr zum Thema">
    <ul class="navigation__list">
        <li class="navigation__item">
            <a class="navigation-item navigation-item--listing" href="#">
                <!-- file-text.svg -->
                <svg class="navigation-item__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><!-- … --></svg>
                <span class="navigation-item__title">Titel</span>
                <span class="navigation-item__description">Beschreibung</span>
            </a>
        </li>
    </ul>
</nav>
```

- Ansichten als Modifier an Navigation und Eintrag: ohne Modifier einfache
  Liste, `--listing` mit Icon-Kachel und Beschreibung (Titel dann als
  Überschrift `<h2>`–`<h6>`), `--icon` Icon-Menü nebeneinander, Titel nur für
  Screenreader.
- `<nav>` immer mit `aria-label`.
- Abstand der Einträge über `--navigation-gap`. Trennlinie als
  `border-bottom` am `<li>` in `--theme-ruler`. Listenpunkte ohne vertikales
  Padding.
- Der Eintrag spannt sich über die volle Breite, Styles auf dem `<a>`. Bei
  Hover und Fokus wird der Hintergrund eingefärbt; der Eintrag ragt dafür um
  sein horizontales Padding heraus (negatives `margin-inline`), der Text
  bleibt bündig.
- Farben des Eintrags mit Theme-Fallback lesen:

  | Variable | Standard | Hover/Fokus |
  |---|---|---|
  | `--navigation-item-font-color` | `--theme-text` | `--theme-text-important` |
  | `--navigation-item-background-color` | `transparent` | `--theme-subtle` |
  | `--navigation-item-description-color` | `--theme-text-muted` | `--theme-text` |
  | `--navigation-item-icon-color` | `--theme-text` | `--theme-text-important` |
  | `--navigation-item-icon-background-color` | `--theme-subtle` | `--theme-subtle-active` |

### Richtext

`<div class="richtext">` um den ganzen Fließtext mit Standard-Tags (`p`,
`ul`, `ol`, `table`, `h2`–`h4`, `blockquote`, `a`, `strong`, `em`). Keine
Styles auf `.richtext` selbst; Modulklassen dürfen ergänzt werden
(`richtext feature__content`).

### Weitere vorhandene Bausteine

Accordion, Bild mit Bildunterschrift und Copyright, Überschrift,
Formularfelder (Textfeld, Textarea, Auswahl, Checkbox, Radio, Upload, Datum)
mit Label, Beschreibung und Fehlermeldung. Für sie gibt es noch keine
Markup-Vorgabe: Aufbau nach den allgemeinen Regeln oben, Zustände (offen,
Fehler, Disabled) auf der Übersichtsseite zeigen.
