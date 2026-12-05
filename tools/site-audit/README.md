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

## Entwicklung

```bash
ddev exec npm run test:site-audit   # node:test, lokale HTTP-Server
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
| `lib/analyse/` | Auswertungen (`compare`) |
| `lib/report/` | Ausgabeformate |

Ein neuer Extraktor ist ein Objekt
`{name, fields, extract({html, headers, url}) => {fields, links}}` in
`lib/extract/index.js`; neue Auswertungen und Ausgabeformate liegen
daneben, ohne den Crawl zu ändern.
