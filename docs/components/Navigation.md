# Navigation

## Beschreibung
Die `<co:navigation>`-Komponente rendert ein `<nav>`-Element mit der Klasse `navigation` als Container für Navigationsinhalte, z. B. eine Überschrift und eine Linkliste. Der zugängliche Name der Navigation wird je nach Konfiguration über `aria-label` (unsichtbarer Titel) oder über `aria-labelledby` (Verweis auf eine sichtbare Überschrift) gesetzt.

- `aria-label="{title}"` wird ausgegeben, wenn `titleType` = `100` ist (Standard), `title` leer ist oder keine `id` gesetzt ist.
- `aria-labelledby="{id}"` wird ausgegeben, wenn `title`, `id` und ein `titleType` ungleich `100` gesetzt sind. Die Überschrift mit dieser ID wird in der Regel über `<co:navigation.title>` erzeugt.
- Mit `landmark="{false}"` wird statt `<nav>` ein `<div role="group">` ausgegeben: eine benannte Gruppe innerhalb einer Navigation (z. B. Gruppen im Panel der Hauptnavigation), die keinen eigenen Navigationsbereich für Screenreader bildet.

## Aufruf
```html
<co:navigation title="Hauptnavigation">
    ...
</co:navigation>
```

## Parameter
| Parameter   | Typ    | Pflicht | Standard | Beschreibung |
|-------------|--------|---------|----------|--------------|
| `variant`   | string | nein    | –        | Modifier für die Ansicht, z. B. `"listing"` → `navigation--listing`, `"icon"` → `navigation--icon` |
| `class`     | string | nein    | –        | Zusätzliche CSS-Klassen für das `<nav>`-Element |
| `title`     | string | nein    | –        | Titel der Navigation; wird als `aria-label` ausgegeben, falls kein `aria-labelledby` verwendet wird |
| `titleType` | int    | nein    | `100`    | `100` = Titel nur als `aria-label`; jeder andere Wert = sichtbare Überschrift, Verweis per `aria-labelledby` |
| `id`        | string | nein    | –        | ID der sichtbaren Überschrift für `aria-labelledby` |
| `landmark`  | bool   | nein    | `true`   | `true` = `<nav>` (eigener Navigationsbereich); `false` = `<div role="group">` für benannte Gruppen innerhalb einer Navigation |

## Slot
| Slot          | Beschreibung |
|---------------|--------------|
| Standard-Slot | Inhalt der Navigation, z. B. `<co:navigation.title>` und `<co:navigation.list>` mit `<co:navigation.list.item>` |

## Beispiele

### Navigation mit unsichtbarem Titel
```html
<co:navigation title="Hauptnavigation">
    <co:navigation.list>
        <co:navigation.list.item link="t3://page?uid=1">Startseite</co:navigation.list.item>
    </co:navigation.list>
</co:navigation>
```

### Navigation mit sichtbarer Überschrift
```html
<co:navigation title="Mehr zum Thema" titleType="2" id="nav-related">
    <co:navigation.title id="nav-related" type="2">Mehr zum Thema</co:navigation.title>
    <co:navigation.list>
        <co:navigation.list.item link="t3://page?uid=12">Unterseite</co:navigation.list.item>
    </co:navigation.list>
</co:navigation>
```

### Benannte Gruppe innerhalb einer Navigation
Der Titel ist ein `<div>` (`type="0"`) und benennt die Gruppe per `aria-labelledby`.

```html
<co:navigation landmark="{false}" class="main-menu__group" title="Standard-Elemente" titleType="0" id="main-menu-group-137">
    <co:navigation.title type="0" class="main-menu__group-title" id="main-menu-group-137">Standard-Elemente</co:navigation.title>
    <co:navigation.list class="main-menu__list">
        ...
    </co:navigation.list>
</co:navigation>
```

### Variante und zusätzliche Klasse
```html
<co:navigation variant="icon" class="page-footer__social-navigation" title="Social Media">
    ...
</co:navigation>
```

## Verwendung mit TYPO3-Daten

### Menü-Inhaltselement mit `menuProcessor`
Die Überschrift des Inhaltselements dient als Titel. Ist sie verborgen
(`header_layout` = `100`), wird sie nur als `aria-label` ausgegeben.

```html
<f:variable name="id">navigation-{data.uid}</f:variable>

<co:navigation title="{data.header}" titleType="{data.header_layout}" id="{id}">
    <co:navigation.title id="{id}" type="{data.header_layout}">{data.header}</co:navigation.title>
    <co:navigation.list>
        <f:for each="{menu}" as="page">
            <co:navigation.list.item link="{page.link}" current="{page.current}">{page.title}</co:navigation.list.item>
        </f:for>
    </co:navigation.list>
</co:navigation>
```
