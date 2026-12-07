# Requirements

### Überblick & Ziel

`site-audit` vergleicht bisher URLs, Status, Weiterleitungen und
Head-Daten zweier Seiten. Ob die Seiten auch **gleich aussehen**, wird
noch von Hand oder mit Einweg-Skripten geprüft
(`temp/compare-live-scripts/` in KIST, Vergleich des `<main>`-Markups).

Ziel ist ein visueller Regressionstest als Erweiterung von `site-audit`:
Screenshots derselben Seiten von Referenz und Test aufnehmen, Pixel für
Pixel vergleichen und die Abweichungen mit Diff-Bild berichten. Auch
JS-Zustände (Akkordeon offen, Off-Canvas offen, Dropdown) werden über
Szenarien aufgenommen.

Zwei Einsatzfälle mit demselben Werkzeug:

1. **Migration**: alte Seite (Live, z. B. KIST v12) gegen neue Seite
   (lokal oder Staging v14).
2. **Release**: Stand vor dem Deploy (Staging oder Live, eingefroren)
   gegen den neuen Stand auf Staging — vor jeder Veröffentlichung.

Wie bei `site-audit` sind Aufnahme und Auswertung getrennt: Die
Aufnahme legt Bilder und ein Manifest ab, der Vergleich läuft ohne neue
Anfragen auf den gespeicherten Bildern. Die Referenz lässt sich
einfrieren.

### Scope

**In Scope**
- Neue Befehle in `tools/site-audit/`:
  - `shoot reference|test` — Screenshots aufnehmen, Manifest schreiben,
  - `visual` — Referenz- und Test-Bilder vergleichen, Bericht schreiben,
  - `visual run` — `shoot test` + `visual` (Referenz bleibt eingefroren),
  - Optionen `--site <id>`, `--limit <n>`, `--config <datei>`,
    `--all`, `--viewport <name>`, `--page <pfad>`.
- Seitenauswahl:
  - Standard: kuratierte Liste in der Konfiguration (`visual.pages`),
  - `--all`: alle HTML-Seiten (2xx) aus dem Referenz-Schnappschuss von
    `crawl reference`, als Stichprobe für Ausreißer.
- Auflösungen (`visual.viewports`, konfigurierbar), Standard:
  `mobile` 375 px, `tablet` 768 px, `desktop` 1440 px; jeweils ganze
  Seite (Full-Page) mit Höhenbegrenzung.
- Stabilisierung: Animationen/Übergänge aus, `reducedMotion`, durch die
  Seite scrollen (Lazy-Loading), auf Schriften und Netzwerkruhe warten,
  Bereiche ausblenden (`hide`) oder maskieren (`mask`), Cookies vor dem
  Aufruf setzen (z. B. Consent).
- Szenarien für JS-Zustände: Schritte (`click`, `hover`, `press`,
  `wait`, `waitFor`, `scroll`) und Ziel des Screenshots (ganze Seite,
  Viewport oder Element); Selektoren je Seite unterschiedlich möglich,
  weil sich das Markup von alt und neu unterscheidet.
- Vergleich mit `pixelmatch`: Toleranz je Pixel und je Bild,
  unterschiedliche Höhen als eigene Kategorie, Diff-Bild je
  Abweichung.
- Bericht: Markdown (Übersicht) und HTML mit Referenz, Test und Diff
  nebeneinander (Bilder als relative Links), JSON (alle Daten);
  Exit-Code 0/1/2 wie bei `compare`.
- Zugangsdaten (Basic Auth) wie bisher über `SITE_AUDIT_AUTH_*`.
- Chromium und Playwright im DDEV-Web-Container.
- Tests mit `node:test` (lokaler HTTP-Server, echter Chromium im
  Container; Bildvergleich mit erzeugten PNGs).

**Out of Scope (vorerst)**
- Vergleich des Markups/Textinhalts (wie `cmp.py`) — eigener Schritt,
  kann später als Extraktor an dieselbe Aufnahme andocken.
- Andere Browser als Chromium (Firefox, WebKit).
- Bewertungen einzelner Abweichungen (ok/fix mit Begründung) und
  Annehmen einer Abweichung als neue Referenz per Klick.
- Gemeinsamer HTML-Bericht für SEO-Vergleich und visuellen Vergleich
  (der geplante `report.html` für `compare` bleibt eine eigene Aufgabe).
- Einsatz in CI.

### User Stories

- Als Entwickler möchte ich nach einer Migration sehen, welche Seiten
  der neuen Installation anders aussehen als die alte — je Auflösung und
  mit markierten Unterschieden.
- Als Entwickler möchte ich vor einem Release den aktuellen Stand
  einfrieren und nach dem Deploy auf Staging prüfen, ob sich etwas
  ungewollt verändert hat.
- Als Entwickler möchte ich Akkordeons, Off-Canvas, Dropdowns und andere
  JS-Zustände im geöffneten Zustand vergleichen.
- Als Entwickler möchte ich dynamische Bereiche (Datum, Slider, Karten,
  Videos, Cookie-Banner) ausblenden, damit nur echte Unterschiede
  auffallen.

### Akzeptanzkriterien

- `ddev site-audit shoot reference --limit 3` legt für 3 Seiten je
  Auflösung ein PNG und ein Manifest in `var/site-audit/visual/` ab;
  Fortschritt auf der Konsole.
- Zweimal dieselbe Seite aufgenommen und verglichen ergibt „gleich“
  (Stabilisierung wirkt; Test mit Animation und Lazy-Loading).
- Eine geänderte Farbe in einem Bereich ergibt „abweichend“ mit
  Diff-Bild und Anteil abweichender Pixel; eine geänderte Seitenhöhe
  ergibt „Höhe anders“ (Test).
- Ein Szenario „Akkordeon öffnen“ nimmt den geöffneten Zustand auf; ein
  fehlender Selektor ergibt „Fehler“ für dieses Szenario, nicht den
  Abbruch des Laufs (Test).
- `hide` und `mask` wirken auf beide Seiten; ein Selektor je Seite
  (`{reference, test}`) wird richtig zugeordnet (Test).
- `--all` nimmt die HTML-Seiten des Referenz-Schnappschusses, ohne
  `ignore`-Treffer.
- Basic Auth (Staging) funktioniert über Umgebungsvariablen.
- Der SEO-Crawl (`crawl`, `compare`, `run`) lädt Playwright nicht und
  läuft wie bisher.
- `ddev exec npm run lint` ohne Befund, Tests grün.

### Aktueller Zustand

- `tools/site-audit/` (Vorlage `main` 0ad937e): Node/ESM, Befehle
  `crawl`, `compare`, `run`; `lib/{discover,fetch,extract,analyse,
  report}`, Konfiguration `config/site-audit.json` (unbekannte Schlüssel
  sind ein Fehler), Ausgabe `var/site-audit/`, eingefrorene Referenzen in
  `reports/site-audit/`, 65 Tests.
- ddev-Befehl `.ddev/commands/web/site-audit` läuft im Web-Container
  (Node 24); `ddev` reicht nur „0 oder nicht 0“ als Exit-Code durch.
- Kein Playwright, kein Chromium im Container; `webimage_extra_packages`
  enthält in KIST `poppler-utils`, `catdoc`.
- Bootstrap-Breakpoints im Frontend: 576, 768, 992, 1200 px.
- KIST: Live `https://www.kist-escherich.com/` (v12), lokal
  `https://kist-escherich-com-v14.ddev.site/`, Staging
  `https://staging-v14.kist-escherich.com/` (Basic Auth), Sprachen
  `/de/` und `/en/`; Live-Referenz des SEO-Crawls vom 2026-12-05
  (584 Seiten).
- Einweg-Skripte aus der KIST-Migration: `temp/compare-live-scripts/`
  (Markup-Vergleich von `<main>`, Python) — Anregung, kein Code wird
  übernommen.

### Key Decisions (freigegeben 2026-12-06, wie empfohlen)

1. **Playwright als Bibliothek + `pixelmatch`/`pngjs`** statt des
   Testrunners `@playwright/test` mit `toHaveScreenshot`. Der Testrunner
   vergleicht einen Test gegen seine eigene Baseline, nicht zwei
   Umgebungen; Einfrieren, Seitenlisten aus dem Schnappschuss und ein
   eigener Bericht passen besser zum Modell von `site-audit`.
   *Empfehlung.*
2. **Integration in `site-audit`** als eigene Befehle (`shoot`,
   `visual`), gleiche Konfigurationsdatei (Abschnitt `visual`), gleiche
   Sites, Zugangsdaten, `ignore`-Muster und Ausgabe. Playwright wird nur
   in diesen Befehlen per dynamischem `import()` geladen.
   Neue Module:
   - `lib/browser/` — Chromium starten, Kontext je Auflösung,
     Stabilisierung, Szenario-Schritte,
   - `lib/shoot.js` — Ablauf der Aufnahme, Manifest,
   - `lib/analyse/visual.js` — Bildvergleich,
   - `lib/report/visual-{markdown,html}.js`.
   *Empfehlung.*
3. **Chromium im Container** über `.ddev/web-build/Dockerfile`:
   `npx playwright@<version> install --with-deps chromium` mit
   `PLAYWRIGHT_BROWSERS_PATH=/opt/ms-playwright`, Version gleich der
   `playwright`-Version in `package.json`. Das Image bringt den Browser
   mit, kein Download bei jedem Start. Alternative: Debian-Paket
   `chromium` über `webimage_extra_packages` und `executablePath` —
   einfacher, aber die Browser-Version passt nicht sicher zu Playwright.
   *Empfehlung: Dockerfile.* (siehe O1)
4. **Beide Seiten im selben Container aufnehmen** — gleiche
   Browser-Version, Schriften und Kantenglättung; so bleiben nur echte
   Unterschiede. Eine eingefrorene Referenz speichert die Browser-Version
   im Manifest; weicht sie beim Vergleich ab, warnt der Bericht.
5. **Seitenauswahl**: kuratierte Liste `visual.pages` als Standard
   (je Seitentyp eine Seite, Startseite, Modul-Beispielseiten, alle
   Sprachen); `--all` für einen Volllauf aus dem Referenz-Schnappschuss,
   empfohlen nur mit `--viewport desktop`.
6. **Auflösungen** `mobile` 375×812, `tablet` 768×1024, `desktop`
   1440×900 (Breite × Viewport-Höhe), Full-Page bis `maxHeight`
   (Standard 20 000 px, darüber abgeschnitten und im Bericht vermerkt);
   je Seite auf einzelne Auflösungen beschränkbar.
7. **Stabilisierung als Standard** (abschaltbar):
   - CSS: `animation`/`transition` aus, `caret-color: transparent`,
     `scroll-behavior: auto`,
   - Kontext mit `reducedMotion: 'reduce'`,
   - Seite schrittweise durchscrollen, dann nach oben; warten auf
     `document.fonts.ready`, Netzwerkruhe (mit Zeitlimit) und geladene
     Bilder,
   - `hide` (Selektoren → `visibility: hidden`, Platz bleibt) und
     `mask` (Playwright-Maske, Fläche einfarbig) global und je Seite,
   - `cookies` vor dem Aufruf setzen (Consent, Banner aus).
8. **Szenarien** als benannte Liste in `visual.scenarios`, an Seiten
   gehängt (`pages[].scenarios`):
   `{name, viewports?, steps: [{click|hover|press|waitFor: selector},
   {wait: ms}, {scroll: selector}], target: "page"|"viewport"|selector}`.
   Ein Selektor ist ein String (beide Seiten) oder
   `{reference, test}`. Schlägt ein Schritt fehl, wird das Szenario als
   Fehler vermerkt, der Lauf geht weiter.
9. **Vergleich**: `pixelmatch` mit `threshold` 0.1 (Farbabstand je
   Pixel, Kantenglättung ignoriert); eine Aufnahme gilt als gleich, wenn
   höchstens `maxDiffRatio` der Pixel abweichen (Standard 0.001 =
   0,1 %). Unterschiedliche Höhen: Kategorie „Höhe anders“, zusätzlich
   Diff über die gemeinsame Höhe. Kategorien: gleich, abweichend, Höhe
   anders, fehlt im Test, Fehler.
10. **Ablage**
    `var/site-audit/visual/{reference,test}/<site>/<viewport>/<slug>.png`
    + `visual/{reference,test}.json` (Manifest: Werkzeug- und
    Browser-Version, Zeitpunkt, Basis-URL, je Aufnahme Pfad, Szenario,
    Größe, Status, Fehler), Diffs in `visual/diff/`, Berichte
    `visual/report.{md,html,json}`. Bilder kommen nie ins Git.
11. **Last**: ein Browser-Tab je Seite gleichzeitig (`visual.concurrency`
    Standard 1), Pause zwischen Seiten aus `request.delay`; User-Agent
    von Chromium mit Zusatz `ps14-site-audit/<version>`. Aufnahmen gegen
    Live nur auf Anweisung (wie beim Crawl).
12. **Release-Vergleich** über eine zweite Konfiguration
    (`config/site-audit-release.json` mit `reference` = Staging/Live vor
    dem Deploy, `test` = Staging), Aufruf mit `--config`. Kein eigener
    Modus im Werkzeug.

### Konfiguration (Entwurf)

```json
{
    "visual": {
        "viewports": {
            "mobile": { "width": 375, "height": 812 },
            "tablet": { "width": 768, "height": 1024 },
            "desktop": { "width": 1440, "height": 900 }
        },
        "maxHeight": 20000,
        "threshold": 0.1,
        "maxDiffRatio": 0.001,
        "concurrency": 1,
        "cookies": [
            { "name": "cookie_consent", "value": "all" }
        ],
        "hide": [".cookie-banner"],
        "mask": ["iframe", "video", ".news-item__date"],
        "scenarios": {
            "accordion-open": {
                "steps": [
                    { "click": { "reference": ".panel-title a", "test": ".accordion__button" } }
                ],
                "target": "page"
            },
            "offcanvas-open": {
                "viewports": ["mobile"],
                "steps": [
                    { "click": { "reference": ".navbar-toggler", "test": ".offcanvas-toggle" } },
                    { "wait": 300 }
                ],
                "target": "viewport"
            }
        },
        "pages": [
            { "path": "/de/" },
            { "path": "/de/module/akkordeon/", "scenarios": ["accordion-open"] },
            { "path": "/de/news/", "mask": [".news-list__date"], "viewports": ["desktop"] }
        ]
    }
}
```

(Selektoren und Cookie-Namen sind Platzhalter; die KIST-Werte kommen mit
Task 7.)

### Proposed Changes

- Vorlage (`ps14-typo3`, `feature/site-audit-visual` → `main`):
  - `tools/site-audit/lib/browser/**`, `lib/shoot.js`,
    `lib/analyse/visual.js`, `lib/report/visual-*.js`, CLI und
    Konfiguration (`lib/cli.js`, `lib/config.js`) erweitert,
  - `tools/site-audit/test/**` (Aufnahme, Szenarien, Vergleich),
  - `site-audit.example.json` um `visual` ergänzt,
  - `.ddev/web-build/Dockerfile` (Chromium, Playwright-Abhängigkeiten),
  - `package.json`: `playwright`, `pixelmatch`, `pngjs` in
    `devDependencies`,
  - `tools/site-audit/README.md`, `CLAUDE.md` (Befehle `shoot`/`visual`
    lokal/Staging erlaubt, gegen Live nur auf Anweisung), Skill
    `migrating-typo3-projects` (Schritt visueller Vergleich).
- KIST (`kist-escherich`, per Cherry-Pick wie bei `site-audit`):
  `config/site-audit.json` um `visual` (Seitenliste, Szenarien, Masken),
  `config/site-audit-release.json`, Go-Live-Plan ergänzen.

### Offene Punkte (geklärt 2026-12-06, wie empfohlen)

- O1: Chromium-Installation über Dockerfile (Decision 3) — braucht
  `ddev restart` (Image-Neubau, einige Minuten) und `npm install` der
  drei Pakete. *Empfehlung: Dockerfile; beide Schritte führst du aus
  oder gibst sie frei.*
- O2: Eingefrorene Bild-Referenz aufbewahren? Sie ist bei 50 Seiten × 3
  Auflösungen etwa 100–300 MB groß, also nicht im Git. Vorschlag:
  `ddev site-audit shoot freeze` packt `visual/reference/` und das
  Manifest als `reports/site-audit/visual-reference-<datum>.tar.gz`
  (gitignored) bzw. du legst sie in `temp/` ab. *Empfehlung:
  `temp/site-audit/` per Hand kopieren, kein eigener Befehl in Version 1.*
- O3: Seitenliste für KIST — Vorschlag in Task 7 (Startseite, je
  Seitentyp eine Seite, Modul-Beispielseiten, de/en), Freigabe durch
  dich.
- O4: Standard-Toleranz `maxDiffRatio` 0,1 % — nach dem ersten
  KIST-Lauf nachschärfen?

### Risks

- **Markup alt ≠ neu**: Selektoren für Szenarien, `hide` und `mask`
  unterscheiden sich zwischen v12 und v14 → Selektoren je Seite
  (Decision 8).
- **Rauschen**: Datumsangaben, Zufallsreihenfolgen, Slider, Karten,
  Videos, externe Einbettungen, Cookie-Banner → Masken, Stabilisierung;
  Datenstand vorher angleichen (`ddev pull`).
- **Gewollte Unterschiede bei der Migration** (neue Komponenten,
  andere Abstände) machen ganze Seiten „abweichend“ → Bericht nach
  Anteil sortiert, Diff-Bild zum schnellen Sichten; Bewertungen kommen
  später.
- **Lazy-Loading und Höhen**: Durchscrollen vor der Aufnahme;
  Höhenunterschiede verschieben alles darunter → eigene Kategorie.
- **Last auf Live**: Browser lädt alle Assets; ein Tab, Pause, nur auf
  Anweisung, zuerst `--limit`.
- **Selbstaufruf lokal** (FPM-Worker, siehe `ddev-fpm-loop`):
  Parallelität 1.
- **Größe**: Full-Page-Bilder langer Seiten werden groß →
  `maxHeight`, PNG-Kompression, Bilder nur in `var/`.
- **Image-Neubau**: Dockerfile verlängert den ersten `ddev start`;
  Playwright-Version muss in `package.json` und Dockerfile gleich sein
  (Lint-Prüfung oder Kommentar).

### Validierungsansatz

- `node:test`: lokaler HTTP-Server mit Testseiten (Animation,
  Lazy-Bild, Akkordeon, Off-Canvas, wechselndes Datum), Chromium im
  Container; Vergleich mit erzeugten PNGs (gleich, Farbe anders, Höhe
  anders).
- `ddev exec npm run lint` ohne Befund.
- Vorlage lokal: `shoot reference` und `shoot test` gegen dieselbe
  lokale Seite → alles „gleich“.
- KIST lokal gegen lokal (gleich), dann lokal gegen Staging; Live erst
  auf Anweisung.
- Bericht stichprobenartig im Browser prüfen (3–5 Seiten, je
  Auflösung).

# Tasks

### Reihenfolge (Nachtlauf)

Ziel: Nur Task 2 braucht dich (Paketinstallation, Image-Neubau). Ist er
vor der Nacht erledigt, laufen alle weiteren Schritte ohne Rückfrage.

**Vorab mit dir (ca. 10 Minuten)**
1. Du: `ddev npm install -D playwright pixelmatch pngjs` (in
   `~/www/ps14-typo3`).
2. Ich: `.ddev/web-build/Dockerfile.playwright` mit der installierten
   Playwright-Version.
3. Du: `ddev restart` (Image-Neubau).
4. Ich: Probe — Chromium startet im Container und nimmt eine lokale
   Seite auf; Commit Task 2.

**Nachtlauf (in dieser Reihenfolge, Commit je Task nach Lint und Tests)**
1. Task 3 Aufnahme.
2. Task 5 Vergleich und Bericht — vor den Szenarien, damit früh ein
   vollständiger Lauf (Aufnahme → Vergleich → Bericht) steht.
3. Task 4 Szenarien.
4. Task 6 Doku.
5. Probelauf Vorlage: `shoot reference` und `shoot test` gegen die
   lokale Vorlage → alles „gleich“; mit `--limit` und einer künstlichen
   Abweichung gegenprüfen.
6. Task 7 vorbereiten (KIST, Branch `feature/site-audit-visual`):
   Cherry-Pick, Vorschlag Seitenliste (O3) und Szenario-Selektoren aus
   dem Markup von lokal (v14) und Live (v12, nur lesende Abrufe der
   HTML-Seiten), Probelauf lokal gegen lokal.

**Nicht im Nachtlauf**: Screenshots gegen Live oder Staging, Squash
nach `main`, Merge in `kist-escherich`, Push.

**Ohne Vorab-Schritt** ginge nur ein Teil: Konfiguration und CLI ohne
Browser, Prüfung der Szenario-Konfiguration, Doku-Entwurf; Aufnahme,
Bildvergleich und alle Tests mit Chromium bleiben liegen.

### Task 1: Plan
Plan abstimmen, Key Decisions 1–12 und Offene Punkte O1–O4 klären.
Erledigt 2026-12-06: alle Decisions und O1–O4 wie empfohlen.

### Task 2: Chromium und Playwright
Dockerfile, `npm install` (Freigabe), `ddev restart` (Freigabe),
Probe: Chromium startet im Container und nimmt eine lokale Seite auf.

### Notizen Task 2
- Erledigt 2026-12-06: Pakete vom Nutzer installiert (`playwright`
  1.65.2, `pixelmatch` 8, `pngjs` 7); `playwright` in `package.json` und
  `package-lock.json` exakt gepinnt, damit ein späteres `npm install`
  nicht an der Browser-Version im Image vorbeiläuft.
- `.ddev/web-build/Dockerfile.playwright`: `npx playwright@1.65.2
  install --with-deps --only-shell chromium` nach
  `/opt/ms-playwright` (`PLAYWRIGHT_BROWSERS_PATH`); nur die
  Headless-Shell, reicht für Screenshots. Chromium 159.0.8154.6.
- **Zertifikate**: Chromium vertraut der mkcert-CA von DDEV nicht
  (`ERR_CERT_AUTHORITY_INVALID`), anders als `fetch` in Node. Die CA wird
  erst zur Laufzeit eingebunden, nicht beim Image-Bau. Entscheidung:
  Kontext mit `ignoreHTTPSErrors` nur für Basis-URLs auf `*.ddev.site`;
  Zertifikate von Live/Staging werden weiter geprüft.
- Probe: KIST lokal `/de/`, 1440×900, HTTP 200, Seite vollständig
  gestylt. Die Vorlage lädt im Dev-Modus CSS/JS vom Vite-Dev-Server —
  für Probeläufe gegen die Vorlage muss `ddev vite` laufen.
- Beobachtung KIST: Startseite mit Hero-Video → Standard-Maske für
  `video` nötig (Decision 7).

### Task 3: Aufnahme
Konfiguration `visual` (laden, prüfen), Befehl `shoot`, Auflösungen,
Stabilisierung, `hide`/`mask`/`cookies`, Basic Auth, `--all` aus dem
Schnappschuss, Manifest atomar schreiben; Tests.

### Notizen Task 3
- Erledigt 2026-12-06: `lib/visual/config.js` (Abschnitt `visual`,
  optional; Schlüssel `viewports`, `maxHeight`, `threshold`,
  `maxDiffRatio`, `concurrency`, `timeout`, `settle`, `cookies`, `hide`,
  `mask`, `maskDefaults`, `pages`), `lib/browser/session.js` (Playwright
  nur per `import()`), `lib/shoot.js`, Befehl `shoot` mit `--all`,
  `--page`, `--viewport`, `--limit`; `basicCredentials()` in `lib/env.js`.
- Abweichung vom Plan bei den Modulen: Konfiguration in
  `lib/visual/config.js` statt in `lib/config.js` (dort nur eingebunden),
  Browser in `lib/browser/session.js`.
- Standard-Masken `video`, `iframe` (`maskDefaults`); Maskenfarbe
  Magenta. (Mit Task 7 geändert: `video`/`iframe` werden ausgeblendet
  statt maskiert, Schlüssel `hideDefaults` — siehe Notizen Task 7.)
- Seiten: `visual.pages` als Pfad-String oder `{path, viewports, hide,
  mask}`; `--all` nimmt Seiten mit Status 200 ohne Weiterleitung und
  `text/html` aus dem Referenz-Schnappschuss (ohne `ignore`-Treffer);
  `--page` darf auch eine nicht gelistete Seite sein.
- Ablage: Bilder `visual/<seite>/<site>/<viewport>/<slug>.png` (Slug =
  lesbarer Pfad + 8 Zeichen SHA-1 des Schlüssels), Manifest
  `visual/<seite>.json`, Aufnahme-ID `"<pfad> @<viewport>"`.
- Neuer Lauf: Bilder zuerst nach `<site>.partial/`, erst nach allen Sites
  übernommen, dann Manifest — ein Abbruch lässt den alten Stand stehen.
  `--page`/`--viewport` ergänzen die früheren Aufnahmen, jeder andere Lauf
  (auch `--limit`) ersetzt sie.
- Stabilisierung: Übergänge per CSS aus, Animationen über
  `animations: 'disabled'` des Screenshots (endliche springen ans Ende,
  endlose zurück auf den Anfang), `img[loading=lazy]` auf `eager`,
  schrittweise durchscrollen, auf Schriften, Bilder (max. 10 s) und
  Netzwerkruhe (max. 5 s) warten, dann `settle` ms.
- Lange Seiten: `fullPage` + `clip` bis `maxHeight` (ein `clip` ohne
  `fullPage` endet am Viewport — im Test aufgefallen).
- Fehlerseiten (404) werden ebenfalls aufgenommen; Fehler beim Laden
  stehen in der Aufnahme (`error`), der Lauf geht weiter.
- Tests: 79 grün (u. a. echte Aufnahmen gegen einen lokalen Server:
  zweimal dieselbe Seite mit Animation, wechselndem Datum (maskiert) und
  Lazy-Bild ergibt identische Pixel). Browser-Tests werden übersprungen,
  wenn Chromium nicht startet (außerhalb des Containers).
- Probelauf KIST lokal (`/de/`, `/en/` × 3 Auflösungen, aus dem Container
  der Vorlage): 6 Aufnahmen, 0 Fehler, ca. 1,5–5 s je Aufnahme;
  Hero-Video maskiert, Lazy-Bilder geladen.

### Notizen Task 5
- Erledigt 2026-12-06: `lib/analyse/visual.js`,
  `lib/report/visual-{markdown,html}.js`, Befehle `visual` und
  `visual run` (`--all`, `--page`, `--viewport`, `--limit` gehen an die
  Aufnahme der Testseite).
- Kategorien (Reihenfolge = Schwere): `error` (Aufnahme fehlgeschlagen,
  Bild fehlt, Breiten verschieden), `status` (HTTP-Status verschieden),
  `height` (Seitenhöhe verschieden; Pixel über die gemeinsame Höhe
  verglichen), `changed` (Anteil > `maxDiffRatio`), `unpaired` (nur auf
  einer Seite aufgenommen, z. B. `--limit`; nicht offen), `matched`.
  Offen (Exit-Code 1): `error`, `status`, `height`, `changed`.
- `pixelmatch` ohne Kantenglättung (`includeAA: false`), Diff-Bild nur
  für Abweichungen in `visual/diff/<site>/<viewport>/<slug>.png`; alte
  Diff-Bilder werden vor jedem Vergleich gelöscht.
- Berichte im Ordner `visual/` (Bildpfade relativ): `report.md`
  (höchstens 100 Aufnahmen je Kategorie), `report.html` (eine Datei,
  CSS/JS inline, Daten als JSON mit maskiertem `<`, alle Werte per
  `textContent`; Filter Kategorie/Viewport/Site/Pfad, „diff only“;
  standardmäßig nur offene Kategorien), `report.json`.
- Warnung, wenn die Browser-Versionen von Referenz und Test abweichen.
- Tests: 86 grün (Kategorien und Diff mit erzeugten PNGs, Escaping im
  HTML, `visual`/`visual run` über die CLI mit echtem Chromium).
- KIST lokal gegen lokal (`/de/`, `/en/` × 3): 6 gleich, Abweichung
  jeweils 0 Pixel. Gegenprobe mit ausgeblendetem Footer nur im Test:
  „Pixels differ“, 12,84 %; HTML-Bericht im Browser geprüft.

### Task 4: Szenarien
Schritte, Ziele, Selektoren je Seite, Fehler je Szenario; Tests.

### Task 5: Vergleich und Bericht
`pixelmatch`, Kategorien, Diff-Bilder, Bericht Markdown/HTML/JSON,
Exit-Code, `visual run`; Tests.

### Notizen Task 4
- Erledigt 2026-12-06: `visual.scenarios` (`{name: {viewports?, steps,
  target}}`) und `pages[].scenarios` (Namen). Schritte je ein Objekt mit
  genau einer Aktion: `click`, `hover`, `waitFor` (sichtbar), `scroll`
  (Element in den Viewport) mit Selektor (String oder `{reference,
  test}`), `press` mit Tastenname (z. B. `Escape`, abweichend vom
  Planentwurf kein Selektor), `wait` mit Millisekunden. Ziel `page`
  (Standard), `viewport` oder ein Selektor (erstes Element).
- Ein Szenario läuft zusätzlich zur normalen Aufnahme der Seite, in den
  Viewports der Seite, die das Szenario zulässt (`viewports`), und nach
  `--viewport` gefiltert. Aufnahme-ID `"<pfad> @<viewport> #<szenario>"`,
  Datei `<slug>--<szenario>.png`.
- Schritte nutzen das jeweils erste passende Element, Zeitlimit je
  Schritt höchstens 10 s; nach den Schritten `settle` ms. Ein Fehler
  steht als `step <n> (<aktion> <argument>): …` in der Aufnahme, nur
  dieses Szenario fällt aus.
- Übergänge sind per CSS aus, daher öffnen Off-Canvas/Akkordeons ohne
  Warten (Bootstrap liest die Dauer aus dem CSS und schließt sofort ab);
  für Skripte mit eigener Zeitsteuerung gibt es `wait`.
- Berichte zeigen das Szenario (`#name`).
- Tests: 91 grün (Panel per Klick mit Selektor je Seite, Off-Canvas im
  Viewport, fehlender Selektor → Fehler nur für dieses Szenario).

### Task 6: Doku
README, `CLAUDE.md`, Skill `migrating-typo3-projects`.

### Notizen Task 6
- Erledigt 2026-12-06: `tools/site-audit/README.md` (Abschnitt
  „Visueller Vergleich“: Befehle, Konfiguration, Szenarien, Ablage,
  Kategorien, Einsatz Migration/Release), `site-audit.example.json` um
  `visual` ergänzt, `CLAUDE.md` (Eintrag `ddev site-audit …` nennt
  `shoot`/`visual`, Screenshots gegen Live nur auf Anweisung), Skill
  `migrating-typo3-projects` (Schritt 6 visueller Vergleich statt
  „später Playwright“, Schritt 7 Screenshots der Referenz vor dem
  Umschalten sichern).
- Werkzeugversion 0.2.0 (steht in Schnappschüssen, Manifesten und im
  User-Agent).

### Probelauf Vorlage (2026-12-06)
- `ddev vite` gestartet (Vorlage lädt CSS/JS vom Dev-Server), lokal
  `crawl reference` (48 Seiten), dann `shoot reference --all --viewport
  desktop` und `visual run --all --viewport desktop`: 47 Aufnahmen je
  Seite (eine Seite leitet weiter), 47 gleich, höchste Abweichung 0
  Pixel; ca. 0,8 Aufnahmen/s. Aufnahmen gestylt (geprüft). Konfiguration
  und Ergebnisse in `var/site-audit-local/template*` (gitignored).
- Gegenprobe mit künstlicher Abweichung siehe Notizen Task 5 (KIST).

### Task 7: KIST übernehmen
Cherry-Pick in `kist-escherich`, Seitenliste und Szenarien (O3),
`config/site-audit-release.json`, lokaler Probelauf, Go-Live-Plan;
Aufnahme gegen Live nur auf Anweisung.

### Notizen Task 7
- Änderung am Werkzeug (Vorlage): `video` und `iframe` werden standardmäßig
  ausgeblendet (`visibility: hidden`, Schlüssel `hideDefaults`) statt
  maskiert (`maskDefaults` entfällt). Grund aus dem KIST-Probelauf: Eine
  Playwright-Maske wird über alles gezeichnet — das Off-Canvas (mobil) und
  das Flyout des Hauptmenüs (Desktop) liegen über dem Hero-Video und
  verschwanden unter der Magenta-Fläche. Test: Overlay über einem Video
  bleibt sichtbar.
- Änderung am Werkzeug (Vorlage): Ziel-Selektor eines Szenarios wird als
  Ausschnitt der ganzen Seite bei Scrollposition 0 aufgenommen statt per
  Element-Screenshot. Grund aus dem KIST-Probelauf: Der Element-Screenshot
  scrollt zum Element, der Sticky-Header landete je nach Scrollposition
  mitten im Bild (Akkordeon der Produktseite, 0,5 % Abweichung zwischen
  zwei Läufen). Test: Element höher als der Viewport, kein Sticky-Header
  im Bild (schlägt ohne den Fix fehl).
- Änderung am Werkzeug (Vorlage): `lib/cli.js` lädt Vergleich und Berichte
  des visuellen Vergleichs erst bei `visual` (`pixelmatch`, `pngjs`), wie
  Playwright erst bei `shoot`. Sonst bricht in einem Projekt ohne die neuen
  Pakete (KIST vor `npm install`) auch `crawl`/`compare`.
- Fehlt Playwright oder startet Chromium nicht, endet `shoot` mit einer
  Meldung ohne Stacktrace, die den fehlenden Schritt nennt
  (`npm install` bzw. Dockerfile + `ddev restart`).
- KIST (Branch `feature/site-audit-visual` in `kist-escherich-com-v14`,
  2026-12-06/07): alle Commits der Vorlage per Cherry-Pick übernommen
  (ohne Konflikte).
- Seitenliste (O3, Vorschlag, wartet auf Freigabe) in
  `config/site-audit.json`: 31 Seiten aus der Live-Referenz vom
  2026-12-05 — Startseite de/en; Produkte (Übersicht, Kategorie,
  Unterkategorie, Detail SMART ION 121 de/en); Technologien (Übersicht,
  Kategorie, Detail CrossJet); Branchenlösungen (Übersicht, Branche,
  Lösung; e-mobility en); Unternehmen (Übersicht, Über uns, Tech Center,
  Karriere, Stellenangebote, Messen, News-Liste, News-Detail de/en);
  Kontakt de/en, Service & Support, Suche de/en, Newsletter, Impressum,
  Datenschutz. Die Modul-Beispielseiten fehlen absichtlich: sie gibt es
  nur in v14 (für den Release-Vergleich später ergänzen).
- Szenarien: `offcanvas-open` (mobil; bei 768 px gilt schon die
  Desktop-Navigation, der Hamburger ist unsichtbar), `mainmenu-products`
  (Desktop, Hover auf „Produkte“ → Flyout), `search-open` (Desktop),
  `product-accordion-open` (alle Akkordeon-Abschnitte der Produktseite,
  Ziel `.product--accordion`), `product-tab-second` (zweiter Tab der
  technischen Zeichnungen).
- Markup der interaktiven Elemente ist in v12 (live, 4 Seiten per curl
  gelesen) und v14 identisch (Hamburger, Akkordeon, Tabs, Slider) — ein
  Selektor für beide Seiten genügt. Kein Cookie-Banner auf beiden Seiten.
- Probelauf lokal gegen lokal (aus dem Container der Vorlage, da KIST die
  Pakete und Chromium noch fehlen): 108 Aufnahmen; erster Lauf zeigte die
  beiden Werkzeug-Fehler oben (Maske über Overlays, Sticky-Header im
  Element) und 2 Fehler (Hamburger bei 768 px). Nach den Fixes: 106
  Aufnahmen, 106 gleich (höchste Abweichung 0,03 % in 3 Aufnahmen, unter
  der Toleranz), ca. 4 min je Lauf. Szenario-Bilder geprüft (Flyout,
  Off-Canvas offen).
- `config/site-audit-release.json`: Referenz und Test = Staging,
  Ausgabe `var/site-audit-release`, gleicher Abschnitt `visual` (Kopie —
  bei Änderungen der Seitenliste beide Dateien anpassen); `robots` auf
  Staging per Regel normalisiert.
- Go-Live-Plan (`kist-go-live.md`): Validierung um den visuellen
  Vergleich ergänzt, Schritt 2 Screenshot-Referenz von v12 sichern
  (`temp/site-audit/`), Schritt 13 `visual run`, Release-Ablauf mit
  `config/site-audit-release.json`.
- Offen (Nutzer): in KIST `ddev npm install` (Pakete aus `package.json`)
  und `ddev restart` (Chromium-Image); bis dahin meldet `shoot` „Playwright
  is not installed“, `crawl`/`compare` laufen. Danach erster Lauf v12 live
  gegen v14 lokal nur auf Anweisung (`shoot reference --limit 2`, dann
  vollständig).

# Status

- 2026-12-06: Plan angelegt (Branch `feature/site-audit-visual` in der
  Vorlage, von `main` 0ad937e).
- 2026-12-06: Task 1 erledigt; Reihenfolge für den Nachtlauf festgelegt,
  Task 2 wartet auf die Paketinstallation und `ddev restart`.
- 2026-12-06: Task 2 erledigt (Chromium im Container).
- 2026-12-06: Task 3 erledigt (Aufnahme).
- 2026-12-06: Task 5 erledigt (Vergleich und Bericht).
- 2026-12-06: Task 4 erledigt (Szenarien).
- 2026-12-06: Task 6 erledigt (Doku).
- 2026-12-07: Task 7 vorbereitet (KIST-Branch, Seitenliste/Szenarien als
  Vorschlag, lokaler Probelauf 106 gleich); offen: Freigabe O3,
  `npm install`/`ddev restart` in KIST, Live-Lauf, Squash.
- 2026-12-07: Speicher-Fix für `visual` (Diff-Bild als einfacher Puffer
  statt `new PNG()`, das pngjs nie freigab: ca. 28 MB je Aufnahme, Lauf
  über 588 Aufnahmen brach mit 12 GB ab). A/B-Test geprüft: alt 2,9 GB
  bei 100 Aufnahmen, neu konstant ca. 590 MB bei 100 und 200; KIST lokal
  gegen lokal vollständig 588/588 gleich.
