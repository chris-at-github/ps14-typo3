# site-audit

Crawlt eine Website gedrosselt per HTTP, speichert die Fakten jeder URL als
Schnappschuss und vergleicht zwei Schnappschüsse Seite für Seite:
**Referenz** (alte Seite, meist Live) gegen **Test** (neue Seite, lokal
oder Staging). Gedacht für Migrationen und Relaunches, bei denen jede URL
mit Status, Weiterleitung und Metadaten erhalten bleiben soll.

Crawl und Auswertung sind getrennt: Der Crawl sammelt die Fakten, der
Vergleich läuft ohne neue Anfragen auf den gespeicherten Daten. Das
Werkzeug spricht nur HTTP und funktioniert mit jedem CMS und jeder
Version als Referenz.

Zusätzlich vergleicht es das Aussehen: Screenshots derselben Seiten
beider Seiten, Pixel für Pixel, auch mit geöffneten JS-Elementen
(siehe [Visueller Vergleich](#visueller-vergleich)).

## Ablauf

```bash
ddev site-audit crawl reference   # alte Seite crawlen (einmal, einfrieren)
ddev site-audit crawl test        # neue Seite crawlen
ddev site-audit compare           # vergleichen, Bericht schreiben
ddev site-audit run               # crawl test + compare
```

| Option | Bedeutung |
|---|---|
| `--config <datei>` | Konfiguration (Standard `config/site-audit.json`) |
| `--site <id>` | nur diese Site; andere Sites im Schnappschuss bleiben |
| `--limit <n>` | höchstens n Seiten je Site (Probelauf) |

- `crawl test` ruft zusätzlich alle Pfade der Referenz ab — nur so fallen
  Seiten auf, die im Test fehlen.
- Die Referenz lässt sich einfrieren: einmal crawlen und beliebig oft
  gegen lokal oder Staging vergleichen, auch wenn Live längst das neue
  System ist. Vor dem Go-Live `var/site-audit/reference.json` nach
  `reports/site-audit/reference-<datum>.json` kopieren und committen
  (`reports/` im Projekt-Root, gleiche Struktur wie `var/`, wird nicht
  deployt); zum Vergleichen zurück nach `var/site-audit/reference.json`
  kopieren.
- Exit-Code von `compare`/`run`: `0` keine offenen Unterschiede, `1`
  offene Unterschiede, `2` Fehler. `ddev` reicht nur „0 oder nicht 0“
  durch; die genauen Codes liefert
  `ddev exec node tools/site-audit/bin/site-audit.js …`.
- Bricht ein Crawl ab (Server sperrt, verlangt zu lange Pausen), bleibt
  der alte Schnappschuss unverändert.

## Was erfasst wird

Je URL: Statuscode, Weiterleitungskette, endgültige URL und Status,
Content-Type, Dauer, Fehler. Der Extraktor `seo` ergänzt Title,
Description, Robots, `X-Robots-Tag`, Canonical (Tag und Header),
hreflang, H1, `<html lang>`, Open Graph, Twitter Cards, JSON-LD-Typen
und Meta-Refresh.

URLs werden gesammelt aus

- den Sitemaps (`robots.txt` → `Sitemap:`, sonst `<basis>/sitemap.xml`;
  Sitemap-Indizes und gzip werden aufgelöst),
- URL-Listen (`urlLists`, eine URL je Zeile oder CSV),
- optional verfolgten Links (`follow`, nur ohne Query-String, keine
  Dateien).

Ein Crawl verlässt nie den Host seiner Seite: Weiterleitungen auf einen
anderen Host werden festgehalten, nicht verfolgt; Sitemaps, die in der
`robots.txt` auf einen anderen Host zeigen (z. B. die Live-Domain in der
lokalen Kopie), werden mit ihrem Pfad auf dem eigenen Host abgerufen.

## Konfiguration

Vorlage: [`site-audit.example.json`](site-audit.example.json), im Projekt
als `config/site-audit.json`. Relative Pfade gelten ab dem Projekt-Root.
Unbekannte Schlüssel sind ein Fehler.

| Schlüssel | Bedeutung |
|---|---|
| `sites` | Liste `{id, reference, test}` mit den Basis-URLs |
| `sitemaps` | URLs aus den Sitemaps holen (Standard `true`) |
| `urlLists` | Dateien mit zusätzlichen URLs |
| `follow` | `{enabled, maxPages}` — interne Links verfolgen (Standard aus, höchstens 5000) |
| `ignore` | reguläre Ausdrücke auf den Schlüssel (Pfad + Query); gilt beim Crawl und beim Vergleich |
| `normalize` | Ersetzungen vor dem Vergleich: `{pattern, replace, field?, side?, why}`; `why` ist Pflicht |
| `normalizeDefaults` | Standard-Regeln an/aus (Hash in `_processed_`-Dateien, Cache-Buster an Assets; Standard `true`) |
| `fields` | nur diese Felder vergleichen (Standard: alle) |
| `request` | `concurrency` (2), `delay` ms (250), `timeout` ms (20000), `retries` (1), `userAgent`, `abortAfterBlocked` (20) |
| `output` | Verzeichnis für Schnappschüsse und Berichte (Standard `var/site-audit`) |

Der Schlüssel einer Seite ist ihr Pfad unter der Basis-URL samt Query.
Gleicher Schlüssel auf beiden Seiten = dieselbe Seite. URLs in Canonical,
hreflang, Open Graph und Weiterleitungszielen werden vor dem Vergleich auf
ihre Site abgebildet (`https://www.example.org/de/` und
`https://example.ddev.site/de/` werden beide zu `{main}/de/`).

### Zugangsdaten

Basic Auth (z. B. Staging) nie in die Konfiguration: Variablen
`SITE_AUDIT_AUTH_REFERENCE` bzw. `SITE_AUDIT_AUTH_TEST` mit
`user:password`, aus der Umgebung oder der gitignorierten `.env` im
Projekt-Root (nur diese Schlüssel werden gelesen). Der Header geht nur an
den Host der jeweiligen Seite.

## Rücksicht auf den Server

- `delay`: Mindestabstand zwischen zwei Anfragen an den Host, über alle
  parallelen Anfragen hinweg. Ein `Crawl-delay` in der `robots.txt`
  (Gruppe `ps14-site-audit`, sonst `*`) erhöht ihn.
- 429/503: Wartezeit aus `Retry-After` (ohne Angabe 5 s, dann 10 s), der
  ganze Host pausiert, höchstens zwei weitere Versuche. Verlangt der
  Server mehr als 60 s, bricht der Crawl ab.
- Nach `abortAfterBlocked` gesperrten oder fehlgeschlagenen Anfragen in
  Folge (403, 429, 503, keine Antwort) bricht der Crawl ab (`0` = nie).
- Nur GET; Links mit Query-String werden nicht verfolgt (oft Aktionen wie
  Filter oder Merkliste).
- Für Live: `"concurrency": 2, "delay": 250`, außerhalb der
  Geschäftszeiten, zuerst ein Probelauf mit `--limit`.

## Bericht

| Kategorie | Bedeutung |
|---|---|
| Missing in test | Referenz liefert die Seite, Test nicht (4xx/5xx/keine Antwort) |
| Status or redirect changed | anderer Statuscode oder neue/andere Weiterleitung |
| Fields changed | beide liefern die Seite gleich, Felder unterscheiden sich |
| Only in test | Pfad nur auf der Test-Seite bekannt |
| Not crawled in test | im Test nicht abgerufen (z. B. `--limit`) |
| Matched | keine Unterschiede |

- `report.md`: Übersicht, Abweichungen je Feld, Seiten je Kategorie
  (höchstens 100 je Kategorie und Site).
- `report.json`: alle Daten.

Felder werden nur verglichen, wenn Status und Weiterleitung auf beiden
Seiten gleich sind; eine neue Weiterleitung erscheint als solche.

## Visueller Vergleich

Screenshots mit Chromium (Playwright) von Referenz und Test, Vergleich
mit `pixelmatch`. Gleicher Aufbau wie der Crawl: aufnehmen, einfrieren,
beliebig oft vergleichen.

```bash
ddev site-audit shoot reference   # Referenz aufnehmen (einmal, einfrieren)
ddev site-audit shoot test        # Test aufnehmen
ddev site-audit visual            # vergleichen, Bericht schreiben
ddev site-audit visual run        # shoot test + visual
```

| Option | Bedeutung |
|---|---|
| `--all` | alle HTML-Seiten (200, ohne Weiterleitung) aus dem Referenz-Schnappschuss von `crawl reference` statt `visual.pages` — Volllauf, am besten mit `--viewport desktop` |
| `--page <pfad>` | nur diese Seite (auch eine nicht gelistete), ergänzt die früheren Aufnahmen |
| `--viewport <name>` | nur diese Auflösung, ergänzt die früheren Aufnahmen |
| `--limit <n>` | höchstens n Seiten je Site |

Beide Seiten im selben Container aufnehmen: gleiche Browser-Version und
Schriften, nur echte Unterschiede bleiben übrig. Der Bericht warnt, wenn
die Browser-Versionen von Referenz und Test abweichen (z. B. eine alte,
eingefrorene Referenz nach einem Playwright-Update).

Chromium steckt im DDEV-Web-Image (`.ddev/web-build/Dockerfile.playwright`,
Headless-Shell). Die Version von `playwright` ist in `package.json`
exakt gepinnt und muss zur Version im Dockerfile passen; nach einer
Änderung `ddev restart`. Zertifikate lokaler `*.ddev.site`-Adressen
werden nicht geprüft (Chromium kennt die DDEV-CA nicht), alle anderen
schon.

### Konfiguration `visual`

Abschnitt in `config/site-audit.json` (Beispiel in
[`site-audit.example.json`](site-audit.example.json)). Sites,
Zugangsdaten, `ignore`, `request.delay`, `request.userAgent` und `output`
gelten wie beim Crawl.

| Schlüssel | Bedeutung |
|---|---|
| `pages` | Seiten: Pfad (`"/de/"`) oder `{path, viewports, hide, mask, scenarios}` |
| `viewports` | `{name: {width, height}}`, Standard `mobile` 375×812, `tablet` 768×1024, `desktop` 1440×900 |
| `maxHeight` | höchste Aufnahme in px (20000), darüber abgeschnitten |
| `hide` | Selektoren, die auf allen Seiten unsichtbar werden (`visibility: hidden`, Platz bleibt), z. B. Cookie-Banner, Videos |
| `hideDefaults` | `video` und `iframe` immer ausblenden (Standard `true`) |
| `mask` | Selektoren, die auf allen Seiten magenta abgedeckt werden, z. B. Datum, Slider |
| `cookies` | `[{name, value}]`, vor dem Aufruf gesetzt (z. B. Consent) |
| `scenarios` | JS-Zustände, siehe unten |
| `threshold` | Farbabstand, ab dem ein Pixel als anders gilt (0.1) |
| `maxDiffRatio` | Anteil abweichender Pixel, bis zu dem eine Aufnahme gleich ist (0.001 = 0,1 %) |
| `concurrency` | gleichzeitige Seiten (1) |
| `timeout` | ms je Seite (30000) |
| `settle` | ms Pause vor der Aufnahme (500) |

Ein Selektor ist ein String für beide Seiten oder `{"reference": …,
"test": …}`, wenn sich das Markup unterscheidet (Migration).

`hide` oder `mask`? Eine Maske wird über alles gezeichnet, auch über ein
Menü oder Overlay, das darüber liegt (Off-Canvas, Flyout über einem
Hero-Video). Elemente, die verdeckt werden können, daher ausblenden;
maskieren nur, was sichtbar bleiben soll und sich von selbst ändert.

Vor jeder Aufnahme: Übergänge aus, CSS-Animationen angehalten,
`prefers-reduced-motion`, Lazy-Bilder geladen (Seite durchgescrollt),
Warten auf Schriften, Bilder und Netzwerkruhe.

### Szenarien

Zustände nach Klicks (Akkordeon, Off-Canvas, Dropdown, Tabs, Lightbox):

```json
"scenarios": {
    "menu-open": {
        "viewports": ["mobile"],
        "steps": [{ "click": { "reference": ".navbar-toggler", "test": ".offcanvas-toggle" } }],
        "target": "viewport"
    },
    "accordion-open": {
        "steps": [{ "click": ".accordion__button" }, { "wait": 200 }],
        "target": ".accordion"
    }
},
"pages": [{ "path": "/de/module/akkordeon/", "scenarios": ["accordion-open", "menu-open"] }]
```

- Schritte: `click`, `hover`, `waitFor` (bis sichtbar), `scroll` (in den
  Viewport) mit Selektor; `press` mit Tastenname (`"Escape"`); `wait` mit
  ms. Es zählt jeweils das erste passende Element.
- Ziel: `page` (ganze Seite, Standard), `viewport` (sichtbarer Bereich,
  z. B. für Off-Canvas) oder ein Selektor (nur dieses Element).
- Ein Szenario läuft zusätzlich zur normalen Aufnahme, in den Viewports
  der Seite, die es mit `viewports` zulässt.
- Scheitert ein Schritt, ist nur diese Aufnahme ein Fehler
  (`step 2 (click .x): …`).

### Ablage und Bericht

`<output>/visual/`:

| Pfad | Inhalt |
|---|---|
| `reference.json`, `test.json` | Manifest: Browser-Version, je Aufnahme URL, Status, Größe, Fehler |
| `reference/`, `test/` | `<site>/<viewport>/<pfad>-<hash>[--<szenario>].png` |
| `diff/` | Diff-Bilder der Abweichungen (abweichende Pixel rot) |
| `report.html` | Referenz, Test und Diff nebeneinander, Filter nach Kategorie, Viewport, Site, Pfad |
| `report.md`, `report.json` | Übersicht bzw. alle Daten |

| Kategorie | Bedeutung |
|---|---|
| Error | Aufnahme fehlgeschlagen (Laden, Szenario-Schritt) oder Breiten verschieden |
| Status differs | HTTP-Status verschieden (z. B. 200 → 404) |
| Height differs | Seitenhöhe verschieden; Pixel über die gemeinsame Höhe verglichen |
| Pixels differ | mehr als `maxDiffRatio` der Pixel anders |
| One side only | nur auf einer Seite aufgenommen (z. B. `--limit`), nicht offen |
| Matched | gleich im Rahmen der Toleranz |

Exit-Code wie bei `compare`. Ein neuer Lauf schreibt die Bilder erst in
ein temporäres Verzeichnis; bricht er ab, bleiben Bilder und Manifest des
letzten Laufs stehen. `--page` und `--viewport` ergänzen die früheren
Aufnahmen, jeder andere Lauf ersetzt sie.

Die Bilder kommen nicht ins Git (bei 50 Seiten × 3 Auflösungen einige
100 MB). Eine eingefrorene Referenz zum Aufbewahren als Ganzes kopieren
(`visual/reference.json` und `visual/reference/`), z. B. nach
`temp/site-audit/visual-reference-<datum>/`.

### Einsatz

- **Migration**: Referenz = alte Live-Seite, Test = lokal oder Staging.
  Datenstand vorher angleichen; Selektoren je Seite für Szenarien,
  `hide` und `mask`.
- **Release**: zweite Konfiguration (z. B.
  `config/site-audit-release.json`, Referenz = Staging vor dem Deploy,
  Test = Staging danach), Aufruf mit `--config`.
- Aufnahmen gegen Live wie der Crawl: gedrosselt (`concurrency` 1,
  `request.delay`), zuerst `--limit`.

## Entwicklung

```bash
ddev exec npm run test:site-audit   # node:test, lokale HTTP-Server, Chromium (im Container)
ddev exec npm run lint
```

| Datei | Aufgabe |
|---|---|
| `bin/site-audit.js` | Einstieg |
| `lib/cli.js` | Argumente, Befehle, Exit-Codes |
| `lib/config.js` | Konfiguration laden und prüfen |
| `lib/crawl.js` | Ablauf je Site, Schnappschuss |
| `lib/discover/` | `robots.txt`, Sitemaps, URL-Listen |
| `lib/fetch/` | HTTP-Client mit Drosselung, Retry, Abbruch |
| `lib/extract/` | Extraktoren (Fakten aus einer Seite) |
| `lib/analyse/` | Auswertungen (`compare`, `visual`) |
| `lib/report/` | Ausgabeformate |
| `lib/shoot.js` | Ablauf der Aufnahmen je Site, Manifest |
| `lib/browser/` | Chromium (Playwright), Stabilisierung, Szenario-Schritte |
| `lib/visual/` | Konfiguration `visual` |

Ein neuer Extraktor ist ein Objekt
`{name, fields, extract({html, headers, url}) => {fields, links}}` in
`lib/extract/index.js`; neue Auswertungen und Ausgabeformate liegen
daneben, ohne den Crawl zu ändern.
