# Requirements

### Überblick & Ziel

Bei Migrationen und Relaunches muss jede URL der alten Seite mit Status,
Weiterleitung und Metadaten erhalten bleiben. Bisher wurde das je Schritt
mit Einweg-Skripten geprüft (`temp/compare-live-scripts/`). Ziel ist ein
eigenes, wiederverwendbares Werkzeug `site-audit` in der Vorlage: eine
Website gedrosselt per HTTP crawlen, die Fakten je URL als Schnappschuss
speichern und zwei Schnappschüsse (Referenz = Live/alt, Test = lokal/neu)
Seite für Seite vergleichen.

Aufbau nach dem Grundgedanken von Screaming Frog: **Crawl und Auswertung
sind getrennt**. Der Crawl sammelt Rohdaten, Auswertungen (zuerst der
Vergleich, später Einzelprüfungen) laufen ohne neue Anfragen auf den
gespeicherten Daten.

Das Werkzeug wird neu geschrieben. Das Tool `seo-compare` eines Kollegen
(internes Repository, nicht unser Eigentum) diente nur als Anregung für
den Funktionsumfang; es wird kein Code und kein Text daraus übernommen.

### Scope

**In Scope (Version 1)**
- Werkzeug unter `tools/site-audit/` im Vorlage-Repo (Node, ESM), über
  `git merge main` in den Kundenprojekten.
- ddev-Befehl `ddev site-audit <befehl>`, läuft im Web-Container.
- Befehle:
  - `crawl reference|test` — eine Seite crawlen, Schnappschuss schreiben,
  - `compare` — Referenz und Test vergleichen, Bericht schreiben,
  - `run` — `crawl test` + `compare` (Referenz bleibt eingefroren),
  - Optionen `--site <id>`, `--limit <n>`, `--config <datei>`.
- URL-Quellen: Sitemaps (`robots.txt` → `Sitemap:`, sonst
  `/sitemap.xml`, Sitemap-Indizes rekursiv), URL-Listen (Dateien),
  optional interne Links verfolgen (ohne Query-String). Der Test-Crawl
  ruft zusätzlich alle Pfade der Referenz ab, damit fehlende Seiten
  auffallen.
- Rücksicht auf den Server: `Crawl-delay` aus `robots.txt`, geringe
  Parallelität, Pause zwischen Anfragen, bei 429/503 warten
  (`Retry-After`), Abbruch nach mehreren Sperren in Folge; bei Abbruch
  bleibt der alte Schnappschuss erhalten.
- Erfasste Fakten je URL: Status, Weiterleitungskette, Title,
  Description, Robots, `X-Robots-Tag`, Canonical (Tag und Header),
  hreflang, H1, `<html lang>`, Open Graph, JSON-LD-Typen, Meta-Refresh.
- Vergleich: URLs beider Seiten auf denselben Pfad abbilden (auch in
  Canonical, hreflang, OG-URLs, Weiterleitungszielen),
  Normalisierungsregeln mit Pflicht-Begründung (`why`), leerer und
  fehlender Wert gelten als gleich.
- Kategorien je Seite: fehlt im Test, Status/Weiterleitung anders,
  Felder anders, nur im Test, nicht gecrawlt, gleich.
- Bericht als Markdown (Übersicht, Abweichungen je Feld mit Beispielen)
  und JSON (alle Daten); Exit-Code 0/1/2 (keine Abweichungen /
  Abweichungen / Fehler).
- Ausgabeverzeichnis konfigurierbar (Standard `var/site-audit/`).
- Tests mit `node:test` (lokale HTTP-Server als Referenz und Test).

**Out of Scope (vorerst, Architektur hält es offen)**
- HTML-Bericht / Dashboard.
- Bewertungen von Abweichungen (ok/fix/question mit Begründung).
- `check`: Prüfungen einer einzelnen Seite (doppelte Titles, fehlende
  Descriptions, kaputte interne Links, Weiterleitungsketten).
- Eigene Felder per CSS-Selektor in der Konfiguration (wie Custom
  Extraction).
- Inhaltsvergleich und gerenderte Seiten mit Playwright (eigener Plan;
  soll als zweiter Abrufmodus an dieselbe Konfiguration und dieselben
  Schnappschüsse andocken).
- CSV-Export.

### User Stories

- Als Entwickler möchte ich vor dem Go-Live die Live-Seite einmal crawlen
  und diesen Stand einfrieren, um später beliebig oft gegen lokal oder
  Staging zu vergleichen — auch wenn Live dann schon das neue System ist.
- Als Entwickler möchte ich sehen, welche URLs im neuen System fehlen,
  anders weiterleiten oder andere Metadaten haben.
- Als Entwickler möchte ich gewollte, systematische Abweichungen mit
  Begründung ausblenden, damit die echten sichtbar bleiben.

### Akzeptanzkriterien

- `ddev site-audit crawl test --limit 20` schreibt einen Schnappschuss
  mit 20 Seiten nach `var/site-audit/test.json`; Fortschritt auf der
  Konsole.
- Ein Sitemap-Index wird aufgelöst; jede URL steht genau einmal im
  Schnappschuss (Schlüssel = Pfad inkl. Query).
- Mit `Crawl-delay: 2` in `robots.txt` liegen zwischen zwei Anfragen an
  den Host mindestens 2 s, unabhängig von der Parallelität (Test).
- Antwortet der Server mehrfach in Folge mit 403/429/503, bricht der
  Crawl ab; der vorhandene Schnappschuss bleibt unverändert (Test).
- `compare` erkennt in den Tests: fehlende Seite, neue Weiterleitung,
  anderes Weiterleitungsziel, geänderten Title, Seite nur im Test;
  gleiche Seiten mit unterschiedlicher Domain in Canonical/hreflang
  gelten als gleich.
- Eine Normalisierungsregel ohne `why` führt zu einem
  Konfigurationsfehler.
- Basic Auth (Staging) funktioniert über Umgebungsvariablen, ohne
  Zugangsdaten in der Konfiguration oder im Repository.
- `ddev exec npm run lint` ohne Befund, Tests grün.

### Aktueller Zustand

- Einweg-Skripte aus der KIST-Migration in `temp/compare-live-scripts/`
  (Python, Vergleich von `<main>`, Suchbegriffe) — Anregung für den
  späteren Playwright-Plan, nicht für Version 1.
- `ps14_crawler` (PHP, TYPO3-Extension) wärmt Caches und prüft nach
  Deploys. Sein Plan (`crawler.md`) sah den Live-Vergleich als Listener
  in `ps14_migration` vor — davon weicht dieser Plan ab (Decision 1).
- Node 24 im DDEV-Web-Container, `package.json` im Projekt-Root
  (`"type": "module"`), ESLint mit Node-Globals für `*.js` und
  `build/**/*.js`.
- `var/` ist gitignored und von ESLint/editorconfig-checker
  ausgeschlossen.
- KIST: Live `https://www.kist-escherich.com/` (v12), lokal
  `https://kist-escherich-com-v14.ddev.site/`, Staging
  `https://staging-v14.kist-escherich.com/` (Basic Auth), Sprachen
  `/de/` und `/en/`.

### Key Decisions (freigegeben 2026-12-04)

1. **Eigenes Node-Werkzeug statt Erweiterung von `ps14_crawler`** —
   Die Referenz ist das alte System (beliebiges CMS, beliebige Version)
   und muss vor dem Go-Live eingefroren werden; das Werkzeug läuft daher
   unabhängig von TYPO3 und spricht nur HTTP. Node passt zur
   Projekt-Toolchain und zum späteren Playwright-Vergleich.
   Alternative: Listener in `ps14_migration` auf `AfterUrlCrawledEvent` —
   verworfen, an TYPO3 v14 gebunden, Referenz nicht einfrierbar.
   *Empfehlung.*
2. **Ablage im Vorlage-Repo** unter `tools/site-audit/`, verteilt per
   `git merge main`. Kein eigenes Repository und keine eigene
   `package.json`: die Abhängigkeit kommt in die `devDependencies` des
   Projekts. Wächst das Werkzeug stark oder wird es außerhalb der
   ps14-Projekte gebraucht, wird es später ein eigenes Paket.
   *Empfehlung.*
3. **Name `site-audit`** — beschreibt den Zweck, deckt Crawl, Vergleich
   und spätere Prüfungen ab; keine Verwechslung mit `ps14_crawler`
   (`crawler:*`).
4. **Architektur: Crawl und Auswertung getrennt**
   - `lib/discover/` — URL-Quellen (robots, Sitemaps, Listen, Links).
   - `lib/fetch/` — HTTP mit `fetch` (Node, `redirect: 'manual'` für die
     Weiterleitungskette), Drosselung je Host, Retry/Backoff, Abbruch.
   - `lib/extract/` — Extraktoren als Module mit einheitlicher
     Schnittstelle (`name`, `fields`, `extract(document, response)`);
     Version 1 hat nur den Extraktor `seo`. Später: eigene Felder per
     Selektor, Inhalt.
   - `lib/snapshot/` — Schnappschuss lesen/schreiben (Metadaten:
     Werkzeugversion, Zeitpunkt, Basis-URL, Crawl-delay, Fehler der
     Sitemaps); Schreiben atomar über temporäre Datei.
   - `lib/analyse/` — Auswertungen als Module; Version 1: `compare`
     (inkl. URL-Abbildung und Normalisierung). Später: `check`.
   - `lib/report/` — Ausgabeformate; Version 1: `markdown`, `json`.
   - `bin/site-audit.js` — CLI.
5. **HTML-Parser `node-html-parser`** (klein, schnell, ohne native
   Abhängigkeiten). Alternative: `parse5`/`cheerio` — spec-genauer, aber
   größer; für Head-Metadaten nicht nötig.
6. **Konfiguration** `config/site-audit.json` im Projekt (versioniert,
   ohne Zugangsdaten); Vorlage `tools/site-audit/site-audit.example.json`.
   Schlüssel: `sites` (`{id, reference, test}`), `sitemaps`, `urlLists`,
   `follow` (`enabled`, `maxPages`), `ignore` (Regex auf den Pfad, auch
   beim Vergleich angewendet), `normalize` (`{pattern, replace, field?,
   side?, why}`), `request` (`concurrency`, `delay`, `timeout`,
   `retries`, `userAgent`, `abortAfterBlocked`), `output`. Relative Pfade
   gelten relativ zum Projekt-Root.
7. **Zugangsdaten** nur per Umgebungsvariablen
   `SITE_AUDIT_AUTH_REFERENCE` / `SITE_AUDIT_AUTH_TEST`
   (`user:password`), wie bei `ps14_crawler`. Der ddev-Befehl reicht sie
   aus der Umgebung des Hosts durch; nie in Konfiguration, Schnappschuss
   oder Bericht.
8. **Standard-Normalisierungen** (abschaltbar): Hash in
   TYPO3-`_processed_`-Dateinamen, Cache-Buster-Query an Assets.
9. **User-Agent** `ps14-site-audit/<version>`, damit Aufrufe in
   Statistiken ausgefiltert werden können; Standard für Live:
   Parallelität 2, Pause 250 ms.

### Proposed Changes

- Vorlage (`ps14-typo3`, `main`):
  - `tools/site-audit/bin/site-audit.js`, `tools/site-audit/lib/**`,
    `tools/site-audit/test/**`, `tools/site-audit/site-audit.example.json`
  - `.ddev/commands/web/site-audit` (ddev-Befehl, Umgebungsvariablen
    durchreichen)
  - `package.json`: `node-html-parser` in `devDependencies`, Skript
    `test:site-audit` (`node --test tools/site-audit/test/`)
  - `eslint.config.js`: Node-Globals für `tools/**/*.js`
  - `.gitignore`: nichts nötig (`var/` ist ignoriert)
  - `CLAUDE.md`: `ddev site-audit …` (lokal/Staging) und
    `ddev exec npm run test:site-audit` erlauben; Crawl gegen Live nur
    auf Anweisung
  - Skill `migrating-typo3-projects`: Schritt „Referenz einfrieren und
    vergleichen“ statt des geplanten Vergleichsskripts
- KIST (`kist-escherich`): `git merge main`, `config/site-audit.json`
  (Sites, Ignore-Muster, Normalisierungen mit Begründung), Go-Live-Plan
  um „Live-Referenz einfrieren“ ergänzen.

### Offene Punkte (geklärt 2026-12-04, wie empfohlen)

- O1: Eingefrorene Referenz versionieren? `var/site-audit/` ist nicht
  versioniert; ein `var`-Aufräumen würde sie löschen. Vorschlag: nach dem
  Einfrieren nach `reports/site-audit/reference-<datum>.json` kopieren und
  committen (Größe bei KIST prüfen, erwartet wenige MB). **Entschieden:
  ja, wenn < 10 MB.**
- O2: Doku: kurze `tools/site-audit/README.md` (Befehle,
  Konfiguration) oder nur Abschnitt im Skill? *Empfehlung: README im
  Werkzeug.* **Entschieden: README im Werkzeug.**
- O3: Crawl gegen Live: wann und mit welcher Last? Vorschlag:
  Parallelität 2, Pause 250 ms, außerhalb der Geschäftszeiten, nur auf
  Anweisung. **Entschieden wie vorgeschlagen.**

### Risks

- **Last auf Live**: Drosselung, `Crawl-delay`, Abbruch bei Sperren;
  zuerst `--limit` als Probelauf.
- **Aktionen auslösen**: Links mit Query-String (Merkliste, Filter,
  Formulare) werden nicht verfolgt; nur GET.
- **Selbstaufruf lokal**: Der Crawl läuft im Web-Container gegen die
  eigene Domain; FPM-Worker begrenzt (siehe `ddev-fpm-loop`).
  Parallelität lokal klein halten.
- **Rauschen im Vergleich** (Domains, Hashes, `noindex` auf Staging):
  URL-Abbildung und Normalisierungen mit Begründung; Regeln greifen auch
  ohne neuen Crawl.
- **Große Sitemaps**: Schnappschuss ohne HTML-Body (nur Fakten), damit
  die Datei klein bleibt.

### Validierungsansatz

- `node:test`: zwei lokale HTTP-Server (Referenz/Test) mit Sitemap,
  Index, Weiterleitungen, 404, 429 mit `Retry-After`, Crawl-delay;
  Vergleich der erwarteten Kategorien.
- `ddev exec npm run lint` ohne Befund.
- KIST lokal: `crawl test --limit 20`, dann vollständiger Test-Crawl;
  Referenz gegen Staging/Live erst auf Anweisung.
- Bericht stichprobenartig gegen die Live-Seite prüfen (3–5 Seiten).

# Tasks

### Task 1: Plan
Plan abstimmen, Key Decisions 1–9 und Offene Punkte O1–O3 klären.
Erledigt 2026-12-04: alle Decisions freigegeben, O1–O3 wie empfohlen.

### Task 2: Grundgerüst
CLI, Konfiguration (laden, prüfen, Pfade), ddev-Befehl,
`package.json`/ESLint, leerer Testlauf.

### Notizen Task 2
- Erledigt 2026-12-04: `tools/site-audit/bin/site-audit.js`,
  `lib/{cli,config,version}.js`, `site-audit.example.json`,
  `.ddev/commands/web/site-audit`, npm-Skript `test:site-audit`,
  ESLint-Globals für `tools/**/*.js`, `./tools` in den
  Artefakt-Ausschlüssen (`deploy/typo3.php`), `CLAUDE.md` (Befehle
  erlaubt). Befehle `crawl`/`compare`/`run` melden noch „not implemented“.
- Konfiguration: unbekannte Schlüssel sind ein Fehler (fängt Tippfehler
  ab und lässt keinen Platz für Zugangsdaten); alle Probleme werden auf
  einmal gemeldet.
- Tests: 19 grün (`ddev exec npm run test:site-audit`).
- **ddev reicht den Exit-Code nicht durch**: `ddev site-audit` endet bei
  jedem Fehler mit 1 (aus 2 wird 1). Die Codes 0/1/2 gelten nur für
  `ddev exec node tools/site-audit/bin/site-audit.js …` — in Task 6
  dokumentieren.
- **Decision 7 angepasst**: Ein Web-Befehl von ddev sieht die
  Umgebung des Hosts nicht, und `ddev exec` hat keine Option für
  Variablen. Zugangsdaten daher aus der Umgebung des Containers oder
  aus der gitignorierten `.env` im Projekt-Root (nur die Schlüssel
  `SITE_AUDIT_AUTH_*`, gelesen mit `util.parseEnv`) — Umsetzung in
  Task 3.
- `node-html-parser` kommt erst mit Task 4 in die `devDependencies`
  (`npm install` braucht eine Freigabe).

### Task 3: URL-Quellen und Abruf
robots/Sitemaps/Listen/Links, `fetch` mit Weiterleitungskette,
Drosselung, Retry, Abbruch; Tests.

### Notizen Task 3
- Erledigt 2026-12-04: `lib/urls.js` (Schlüssel = Pfad unter der Basis +
  Query), `lib/env.js` (Basic Auth aus Umgebung bzw. `.env`, nur
  `SITE_AUDIT_AUTH_*`), `lib/fetch/{gate,client}.js`,
  `lib/discover/{robots,sitemaps,lists}.js`; Tests mit lokalen
  HTTP-Servern (`test/helpers/server.js`), 43 grün.
- `delay` = Mindestabstand zwischen zwei Anfrage-Starts an den Host über
  alle parallelen Anfragen; `Crawl-delay` erhöht ihn, senkt ihn nie.
- 429/503: Wartezeit aus `Retry-After` (sonst 5 s, 10 s), ganzer Host
  pausiert, höchstens 2 zusätzliche Versuche; verlangt der Server mehr
  als 60 s, bricht der Crawl ab. Netzwerkfehler und andere 5xx:
  `retries` mit Backoff 1 s, 2 s, …
- Abbruch nach `abortAfterBlocked` Antworten 403/429/503 bzw. Fehlern in
  Folge (`0` = nie).
- Ein Crawl verlässt nie den Origin seiner Seite: Weiterleitungen auf
  einen anderen Host werden festgehalten, nicht verfolgt; Sitemaps aus
  `robots.txt` auf einem anderen Host (z. B. Live-Domain in der lokalen
  Kopie) werden mit ihrem Pfad auf dem eigenen Origin abgerufen.
- Sitemaps als gzip werden an den Magic Bytes erkannt.
- `ddev`-Zertifikate: `fetch` im Web-Container vertraut ihnen bereits
  (geprüft, HTTP 200) — kein `insecure` nötig.

### Task 4: Extraktion und Schnappschuss
Extraktor `seo`, Schnappschuss atomar schreiben, Fortschritt; Tests.

### Notizen Task 4
- Erledigt: `lib/crawl.js` (Ablauf je Site: robots.txt → Crawl-delay,
  Sitemaps, URL-Listen, beim Test alle Schlüssel der Referenz, Links
  verfolgen), `lib/snapshot.js` (atomar schreiben), `lib/progress.js`,
  `lib/extract/{index,fields}.js` (Schnittstelle der Extraktoren,
  Feldliste).
- Extraktor `seo` (`lib/extract/seo.js`, 2026-12-05, nachdem der Nutzer
  `node-html-parser` 9.0.10 installiert hatte): Felder wie geplant; je
  Meta-Tag gilt das erste Vorkommen; JSON-LD-Typen rekursiv (auch
  verschachtelte Objekte und `@graph`), ungültiges JSON-LD als
  `(invalid JSON-LD)`; Canonical aus dem `Link`-Header nur, wenn die Seite
  keinen Tag hat; Links ohne `rel="nofollow"`. Ohne Extraktor (Tests)
  enthält ein Schnappschuss nur Status und Weiterleitungen.
- Schnappschuss ohne HTML-Body; je Seite `url`, `sources`, `status`,
  `redirects`, `finalUrl`, `finalStatus`, `contentType`, `durationMs`,
  `error`, `fields`. Je Site zusätzlich `crawlDelay`, `robotsStatus`,
  `sitemaps`, `sitemapErrors`, `outside`, `ignored`, `limited`.
- `--site`: andere Sites eines älteren Schnappschusses bleiben erhalten.
- Lokaler Crawl (Freigabe 2026-12-04):
  - Vorlage `https://ps14-typo3.ddev.site/`: 48 Seiten, 0 Fehler,
    Referenz gegen Test 48 gleich.
  - KIST lokal `https://kist-escherich-com-v14.ddev.site/` (aus dem
    Container von ps14-typo3): 517 URLs aus 8 Sitemaps + Startseite, alle
    200 (Startseite 307 → `/de/`), 0 Fehler; die Live-Sitemaps aus
    `robots.txt` wurden auf den lokalen Host umgebogen, Live wurde nicht
    angefragt. Erster Lauf 1,6 Seiten/s (Median 1,3 s je Seite, Caches
    kalt), zweiter 10 Seiten/s. Schnappschuss ~290 KB ohne Felder (O1
    unkritisch).
  - Konfiguration und Ergebnisse in `var/site-audit-local/`
    (gitignored).
  - Mit Extraktor `seo` und `follow` (2026-12-05), KIST lokal: 584
    Seiten (517 aus Sitemaps + 66 nur über Links + Startseite), alle 200
    mit Feldern, Referenz gegen Test 584 gleich; Schnappschuss ~1 MB.
    Beobachtungen für KIST (nicht Teil dieses Plans): 56 Produkt-
    Detailseiten (28 de/en) und die Rechtsseiten/Suche stehen in keiner
    Sitemap; 24 Seiten `noindex,nofollow`, 8 `noindex,follow`; Title der
    Startseite „KIST + ESCHERICH | KIST + ESCHERICH“.

### Task 5: Vergleich und Bericht
URL-Abbildung, Normalisierung, Kategorien, Markdown/JSON, Exit-Code;
Tests.

### Notizen Task 5
- Erledigt 2026-12-05: `lib/analyse/compare.js`, `lib/report/markdown.js`,
  Befehle `crawl`, `compare`, `run` in `lib/cli.js`; Bericht
  `<output>/report.md` (je Kategorie höchstens 100 Seiten) und
  `report.json` (alles).
- Kategorien wie geplant; „fehlt im Test“ = Referenz liefert die Seite
  (2xx oder Weiterleitung auf einen anderen Host), Test nicht.
- Felder werden nur verglichen, wenn Status und Weiterleitung gleich sind
  und beide Seiten 2xx liefern — eine neue Weiterleitung erscheint als
  solche, nicht zusätzlich als geänderte Felder des Ziels.
- Weiterleitung im Vergleich: erster Statuscode + Ziel, auf die Site
  abgebildet (`301 -> {main}/neu/`); Regeln mit `field: "redirect"`
  greifen darauf.
- `ignore` wird beim Vergleich erneut angewendet (Muster nachschärfen
  ohne neuen Crawl).
- Tests: 60 grün (Crawl und Vergleich gegen zwei lokale Server mit einem
  Test-Extraktor, Normalisierung, Bericht).

### Task 6: Doku
README (O2), `CLAUDE.md`, Skill `migrating-typo3-projects`.

### Notizen Task 6
- Erledigt 2026-12-05: `tools/site-audit/README.md` (O2), Skill
  `migrating-typo3-projects` (Schritt 6: `site-audit` für URLs, Status,
  Weiterleitungen und Head-Daten; Inhaltsvergleich mit Playwright als
  eigener Plan; Schritt 7: Referenz vor dem Umschalten einfrieren).
  `CLAUDE.md` schon mit Task 2.
- README und Skill beschreiben den Extraktor `seo` als Ziel; der Hinweis
  „Stand: fehlt noch“ im README fällt mit Task 4 weg.

### Task 7: KIST übernehmen
`git merge main` in `kist-escherich`, `config/site-audit.json`,
lokaler Probelauf, Go-Live-Plan ergänzen; Live-Crawl nur auf Anweisung.

### Notizen Task 7
- 2026-12-05: Squash nach `main` (2d106c9). `git merge main` in
  `kist-escherich` abgebrochen: `main` enthält auch die
  Design-Token-/Theme-Umstellung (ab 3ab069b) mit 25 Konflikten in
  `ps14_site` (SCSS, Header/Footer/Main-Navigation) und
  `eslint.config.js` — eigene Aufgabe. Nach Rücksprache nur `site-audit`
  per Cherry-Pick in `feature/site-audit` (KIST), Konflikt in
  `eslint.config.js` gelöst (KIST-Globals bleiben, `tools/**/*.js`
  ergänzt). Der nächste Merge von `main` bringt dieselben Änderungen noch
  einmal; sie sind identisch und sollten sauber zusammenlaufen.
- `config/site-audit.json`: Live `https://www.kist-escherich.com/` gegen
  lokal, `follow` an (66 Seiten stehen in keiner Sitemap), Ignore
  `/typo3/`, `/fileadmin/`, `no_cache`/`cHash`; noch keine
  Normalisierungen — sie ergeben sich aus dem ersten Vergleich mit Live.
- Go-Live-Plan: Prüfliste, Risiko Redirects, Probelauf (Staging mit
  `SITE_AUDIT_AUTH_TEST`), Task 5 Schritt 2 (Referenz einfrieren) und
  Schritt 13 (Vergleich nach dem Umschalten).
- Probelauf lokal `crawl test --limit 20`: 20 Seiten, 0 Fehler. Live
  wurde nicht gecrawlt (nur auf Anweisung).

### Nachtrag 2026-12-05 (nach dem ersten Live-Crawl von KIST)
- Erster Crawl gegen Live (KIST, auf Anweisung): 584 Seiten, 0 Fehler;
  Vergleich mit lokal: 574 gleich, 10 `ogImage` — 8 nur wegen des
  `_processed_`-Unterordners (`/b/0/` vs. `/0/5/`), 2 wegen eines neueren
  Bildes auf Live (Datenstand).
- Standard-Normalisierung blendet jetzt auch die Unterordner von
  `_processed_` aus (beide Hash-abhängig; ohne Unterordner wie in älteren
  TYPO3-Versionen ebenfalls).
- Eingefrorene Referenzen liegen in `reports/site-audit/` im Projekt-Root
  (Nutzer: `config/` ist der falsche Ort), nicht im Deploy-Artefakt.
- JSON wird mit 4 Leerzeichen geschrieben (`.editorconfig`), damit eine
  versionierte Referenz editorconfig-checker besteht.

# Status

- 2026-12-04: Plan angelegt (Branch `feature/site-audit`).
- 2026-12-04: Task 1 erledigt.
- 2026-12-04: Task 2 erledigt.
- 2026-12-04: Task 3 erledigt.
- 2026-12-05: Task 5 erledigt; lokaler Crawl Vorlage und KIST ohne
  Abweichungen.
- 2026-12-05: Task 6 erledigt.
- 2026-12-05: Task 4 komplett (Extraktor `seo`), 65 Tests grün. Task 7
  freigegeben, wartet auf die Freigabe der Squash-Commit-Message.
- 2026-12-05: Task 7 in KIST, squashed in `kist-escherich` (0c2886d).
- 2026-12-05: Erster Crawl gegen Live, Referenz vorläufig in
  `reports/site-audit/reference-2026-12-05.json`.
