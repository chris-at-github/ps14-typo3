# Requirements

### Überblick & Ziel

Mehrere Aufgaben müssen alle Frontend-URLs einer Installation abrufen:
Seitencache nach einem Flush oder Deploy wärmen, nach einem Deploy Fehler
finden, während einer Migration Live und v14 vergleichen. Bisher deckt das
nur `warming` ab (zwei Zusatz-Extensions, bei KIST bewusst nicht
übernommen, siehe `kist-extensions.md`, P26). Ziel ist eine kleine,
generische Extension `ps14_crawler` in der Vorlage: URLs sammeln, in eine
URL-Tabelle legen, fällige URLs gedrosselt abrufen, Ergebnis je URL
festhalten. Alles
Weitere (Warmup-Quellen, Deploy-Prüfung, Live-Vergleich) hängt sich über
PSR-14-Events an.

### Scope

**In Scope**
- Eigenes Repository `ps14-crawler`, Paket `ps14/ps14_crawler`,
  Extension-Key `ps14_crawler`, Tags `14.x.x` (siehe `own-extensions.md`).
- URL-Quelle `sitemap.xml` je Site und Sprache, inkl. Sitemap-Index
  (Seiten, News, Produkte usw. kommen über die Provider von EXT:seo).
- URL-Tabelle mit `last_crawled_at` (Fälligkeit), Priorität nach
  Änderungen, Retry und Lauf-ID.
- Worker als Symfony-Command `crawler:run`, regelmäßig über den Scheduler
  (Task „Execute console commands“), gedrosselt (Limit, Parallelität,
  Pause).
- Befehle `crawler:sync` (Sitemap abgleichen) und `crawler:invalidate`
  (Site/Sprache/Seite wieder fällig machen) für Hand, Deploy und Nightly.
- Automatisch fällig machen:
  - komplette Site nach `cache:flush` / `cache:warmup` (Deploy über
    `bin/update-system.sh`),
  - eine Seite mit hoher Priorität, wenn ihr Seitencache nach einer
    Redakteursänderung geleert wird.
- PSR-14-Events für Erweiterungen (siehe Key Decisions 5).
- Abschlussbericht je Lauf: Nicht-200, Laufzeiten, neue `sys_log`-Fehler
  seit Laufbeginn; Ausgabe auf der CLI und im TYPO3-Log.
- Doku: `Readme.md`, `CLAUDE.md` (erlaubte Befehle), Skills
  (`updating-typo3-projects`, `migrating-typo3-projects`).

**Out of Scope (vorerst)**
- Live-Vergleich während einer Migration (Metadaten, Titel, URL-Änderungen):
  eigener Plan (`compare-script-plan`), später als Listener im Paket
  `ps14_migration` auf `AfterUrlCrawledEvent`.
- Google: Indexing API ist offiziell nur für JobPosting/BroadcastEvent;
  Search Console URL Inspection API (~2000 Abrufe/Tag) später separat.
- Backend-Modul mit URL-Übersicht und Button „Seite wärmen“ (O2: nicht
  nötig).
- Static File Cache (P27): eigene Session; der Crawler soll aber dessen
  Dateien mit erzeugen können, da er normale Frontend-Requests stellt.
- Mail-Versand des Berichts (O4: nicht gewünscht; ggf. später als
  Listener).

### User Stories

- Als Entwickler möchte ich nach einem Deploy, dass alle Seiten ohne
  Lastspitze im Hintergrund gewärmt werden und ich am Ende sehe, welche
  URLs nicht mit 200 antworten.
- Als Redakteur möchte ich, dass eine geänderte Seite kurz nach dem
  Speichern wieder schnell ausgeliefert wird.
- Als Entwickler möchte ich weitere Prüfungen (Live-Vergleich, Mail) als
  Listener ergänzen, ohne den Crawler anzufassen.

### Akzeptanzkriterien

- `crawler:sync --site=ps14` legt alle `<loc>`-URLs aller Sprachen an
  (Sitemap-Index wird aufgelöst), entfernt nicht mehr enthaltene; jede URL
  steht genau einmal in der Tabelle.
- `crawler:run --limit=50 --concurrency=2` arbeitet höchstens 50 URLs ab,
  nie mehr als 2 gleichzeitig; zweiter paralleler Aufruf beendet sich
  sofort (Lock).
- Nach `bin/update-system.sh` sind alle URLs fällig; spätestens nach
  wenigen Scheduler-Läufen ist keine mehr fällig und der Bericht steht im
  Backend-Log.
- Ohne Auslöser wird jede URL spätestens nach `maxAge` (24 h) erneut
  abgerufen, die am längsten nicht gecrawlte zuerst.
- Speichern eines Inhaltselements macht genau die URLs der betroffenen
  Seite(n) fällig, mit Vorrang vor dem übrigen Bestand.
- Fehlschläge werden mit Backoff wiederholt (max. 3 Versuche), danach
  bis zum nächsten `maxAge` zurückgestellt, Status/Fehlertext stehen am
  Eintrag und im Bericht.
- Staging mit Basic Auth funktioniert über `.env`-Variablen, ohne
  Zugangsdaten in Repository oder Datenbank.
- Lokal kein FPM-Deadlock (siehe Risiken).
- `ddev exec npm run lint` ohne Befund, PHPStan inkl. Deprecation-Regeln.

### Aktueller Zustand

- KIST (v14): Scheduler-Tasks [5]/[6] `warming:cachewarmup` (de/en) aus
  v12 übernommen, `warming` ist nicht installiert — Tasks laufen ins Leere.
- `bin/update-system.sh` ruft `cache:flush` und `cache:warmup`.
- Sitemap: `/de/sitemap.xml` ist ein Index mit `pages`, `news`,
  `kistProduct`; robots.txt nennt die Live-Sitemaps.
- Guzzle ist über den Core vorhanden (`GuzzleClientFactory`,
  `RequestFactory`).
- Core-Events: `CacheFlushEvent` und `CacheWarmupEvent` feuern nur in den
  CLI-Befehlen `cache:flush` / `cache:warmup`. „Alle Caches leeren“ im
  Backend und das Leeren des Seitencaches nach dem Speichern laufen über
  den DataHandler; dafür gibt es in v14 nur den Hook
  `clearCachePostProc` (kein PSR-14-Event).
- EXT:staticfilecache 16.x unterstützt TYPO3 14 und hat eine eigene
  „Boost-Mode“-Queue (Neuaufbau geleerter Dateien). Sie deckt nur den
  Static-File-Cache ab, keine Sitemap-Vollläufe, Berichte oder Events —
  kein Ersatz, ggf. später Zusammenspiel (P27).

### Key Decisions (freigegeben 2026-12-01)

1. **Eigene Extension statt `warming`** — `ps14_crawler`, generisch in der
   Vorlage, keine Fremdabhängigkeit außer Core (inkl. `typo3/cms-scheduler`
   als `suggest`, nicht `require`). *Empfehlung.*
2. **URL-Quelle nur `sitemap.xml`** (je Site-Sprache aus der
   Site-Konfiguration, Index rekursiv). Was nicht in der Sitemap steht,
   wird nicht gewärmt; weitere Quellen per `ModifyUrlsEvent`. Alternative:
   Seitenbaum + Typolink — verworfen, doppelt zur Sitemap und ohne
   Datensätze (News, Produkte).
3. **Requests über HTTP gegen die öffentliche Domain** (echte
   Frontend-Requests inkl. Middlewares, Static File Cache). Alternative:
   interne Sub-Requests (`Application::handle`) — schneller, aber nicht der
   echte Weg und fehleranfällig mit globalem Zustand. Lokal (DDEV) wird die
   Basis-URL per `.env` auf den Container umgebogen, wenn nötig.
4. **URL-Tabelle mit `last_crawled_at` statt Job-Queue** (Idee des
   Nutzers, O5): `tx_ps14crawler_url`, eine Zeile je URL, dauerhaft
   (keine TCA/Backend-Bearbeitung, nur `ext_tables.sql`): `url`
   (Hash-Index, eindeutig), `site`, `language`, `page_uid` (falls
   ermittelbar), `last_crawled_at` (leer = noch nie / wieder fällig),
   `priority` (nur `0`/`1`, `1` = nach Redakteursänderung),
   `status` (`idle|running`), `attempts`, `not_before`,
   `last_status_code`, `last_duration_ms`, `last_error`, `run_id`,
   `source`, `crdate`, `tstamp`.
   - Fällig ist eine URL, wenn `last_crawled_at` leer oder älter als
     `maxAge` (Standard 24 h, Extension-Konfiguration) ist.
   - Reihenfolge: `priority DESC`, dann `last_crawled_at ASC` (leer
     zuerst). Es gibt keine „wichtigen“ Seiten; nur eine gerade
     bearbeitete Seite rückt vor.
   - Flush/Deploy setzt `last_crawled_at` aller URLs der Site auf leer,
     eine Änderung nur die der betroffenen Seite (+ `priority = 1`).
   - Sitemap-Abgleich (`crawler:sync`, auch Teil von flush/deploy und
     nächtlich): neue URLs anlegen, nicht mehr enthaltene löschen.
   - Damit entfällt Deduplizierung und das Aufräumen erledigter Jobs.
   Alternative: Symfony Messenger — verworfen, keine
   Priorität/Fälligkeit/Bericht ohne Eigenbau.
5. **Events** (alle `final`, im Paket):
   - `ModifyUrlsEvent` — beim Sitemap-Abgleich: URLs ergänzen/entfernen,
     Priorität setzen.
   - `BeforeUrlCrawledEvent` — Request-Optionen (Header, Basic Auth,
     User-Agent) ändern oder URL überspringen.
   - `AfterUrlCrawledEvent` — Response (Status, Header, Body als Stream,
     Dauer) an Listener; der Body wird nicht gespeichert.
   - `AfterCrawlCompletedEvent` — Lauf fertig (keine fälligen URLs mehr
     seit dem Auslöser): Zusammenfassung für den Bericht.
6. **Auslöser**
   - `cache:flush`/`cache:warmup` (CLI, Deploy): Listener auf
     `CacheWarmupEvent` (Gruppe `pages`) gleicht die Sitemap ab und macht
     alles fällig (`source=deploy`).
     `CacheFlushEvent` nur, wenn eine Option es aktiviert — sonst doppelt.
   - Backend „Alle Caches leeren“ / „Seitencache leeren“: Hook
     `clearCachePostProc` (einziger Weg in v14; Ausnahme von der
     „keine Hooks“-Regel, freigegeben). Komplett-Flush → alles,
     Seiten-Cache einer Seite → diese Seite (`source=change`, hohe
     Priorität).
   - Regelmäßiger Volllauf (O3: ja, Standard): ergibt sich aus `maxAge`
     — jede URL wird spätestens nach 24 h erneut abgerufen, ohne eigenen
     Nightly-Task. Ein nächtlicher `crawler:sync` gleicht die Sitemap ab.
7. **Worker-Takt**: Scheduler jede Minute `crawler:run --limit=…
   --concurrency=2 --max-time=50`; Lock über die TYPO3-Locking-API,
   verwaiste `running`-Einträge nach Timeout zurück auf `idle`.
   Retry: Backoff 1/5/15 min, max. 3 Versuche.
8. **Zugangsdaten** (Staging Basic Auth): nur per Umgebungsvariablen
   (`PS14_CRAWLER_AUTH_USER`/`…_PASSWORD` in `shared/.env`; seit 14.0.1
   eine Variable `PS14_CRAWLER_AUTH=user:password`, siehe Nachtrag), gesetzt im
   mitgelieferten Listener auf `BeforeUrlCrawledEvent`. Nie im Repository
   oder in der Datenbank (vgl. v12-`warming`-Konfiguration). Gesetzt
   wird der Header nur, wenn die Variablen vorhanden sind; da der Server
   ihn bei ungeschützten Pfaden ignoriert, funktioniert das auch, wenn nur
   Teile einer Instanz geschützt sind. Ein 401 erscheint im Bericht als
   Hinweis auf fehlende/falsche Zugangsdaten.
9. **Bericht** (O2: CLI + Bericht, O4: keine Mail): Inhalt —
   `sys_log`-Fehler (`error > 0`) seit Laufbeginn, Nicht-200-URLs,
   langsamste URLs, Anzahl fälliger URLs. Sichtbar an drei Stellen:
   - **Backend, Modul „Log“** (`sys_log`, Core-Modul `belog`): je
     abgeschlossenem Lauf ein Eintrag mit Zusammenfassung (Fehler als
     Warnung/Fehler markiert) — ohne eigenes Backend-Modul.
   - **CLI** `crawler:report [--run=…]`: Details (alle Nicht-200-URLs,
     Fehlertexte) aus der URL-Tabelle, lokal per `ddev exec`, auf dem
     Server per SSH.
   - **Logdatei** `var/log/typo3_ps14_crawler_*.log` (PSR-3-Logger,
     eigener Kanal) mit jeder fehlgeschlagenen URL.
10. **Einstellungen** über `ext_conf_template.txt`/Extension-Konfiguration
    (User-Agent, Timeout, Parallelität, Pause, Aufbewahrung, Auslöser
    an/aus); keine Site Settings, da der Crawler site-übergreifend läuft.

### Proposed Changes

- Neues Repository `ps14-crawler` (anlegen + Composer-Token: Nutzer):
  - `Classes/Command/{Sync,Invalidate,Run,Report}Command.php`
  - `Classes/Service/SitemapUrlCollector.php` (Index rekursiv, gzip,
    Fehler je Sitemap melden)
  - `Classes/Domain/{UrlRepository,CrawlUrl,Status,Source}.php`
    (QueryBuilder, Enums)
  - `Classes/Crawler/Crawler.php` (Guzzle-Pool, Drosselung, Events)
  - `Classes/Event/*` (vier Events), `Classes/EventListener/`
    (`CacheWarmupListener`, `BasicAuthListener`)
  - `Classes/Hook/ClearCacheHook.php` (`clearCachePostProc`)
  - `Classes/Report/RunReport.php` (+ `sys_log`-Abfrage)
  - `ext_tables.sql`, `ext_localconf.php` (Hook), `ext_conf_template.txt`,
    `Configuration/Services.yaml`, `Readme.md`,
    `Resources/Public/Icons/Extension.svg`
- Vorlage (`ps14-typo3`, `main`): Einbindung nach `own-extensions.md`
  (VCS-Eintrag, `require`, `SHARED_PACKAGES`, `phpstan.paths.php`),
  `CLAUDE.md` (Befehle `crawler:*` erlauben), Scheduler-Task als
  Beispiel/Doku, Skill-Hinweise.
- KIST (`kist-escherich`): Paket übernehmen, Tasks [5]/[6] durch
  `crawler:run` und nächtlichen `crawler:sync` ersetzen — per Post-SQL
  der Migration
  (reproduzierbar, wie `0040_scheduler_tasks.sql`), `.env` auf Staging um
  Basic-Auth-Variablen ergänzen (Nutzer), P26 schließen.

### Freigaben (2026-12-01)

- Decision 2 (nur Sitemap als Quelle): freigegeben.
- Decision 3 (echte HTTP-Aufrufe): freigegeben; Instanzen können ganz
  oder teilweise per Basic Auth geschützt sein → Decision 8 ist Pflicht
  für Version 1.
- Decision 6 (Hook `clearCachePostProc` als Ausnahme): freigegeben.
- Decisions 1, 4 (Ausarbeitung `last_crawled_at`), 5, 7, 8, 9, 10:
  freigegeben. Damit sind alle Key Decisions freigegeben.

### Offene Punkte (geklärt 2026-12-01)

- O1: Basis-URL lokal = eigene Domain aus der Site-Konfiguration
  (`https://<projekt>.ddev.site`), im Web-Container erreichbar (geprüft:
  HTTP 200). Keine Sonderkonfiguration.
- O2: Kein Backend-Button/-Modul; CLI + Bericht reichen.
- O3: Regelmäßiger Volllauf ja — über `maxAge` (Decision 4/6).
- O4: Keine Mail; Bericht im Backend-Log, per CLI und in der Logdatei
  (Decision 9).
- O5: Keine wichtigen Seiten; Reihenfolge über `last_crawled_at`
  (Decision 4).

### Risks

- **Selbstaufruf-Schleife / FPM-Erschöpfung**: Crawler-Requests aus einem
  Web-Request heraus (z. B. Hook beim Speichern) würden FPM-Worker
  blockieren (siehe `/de/sitemap.xml`-Schleife 2026-11-27). Gegenmaßnahme:
  Hook und Listener reihen nur ein, abgerufen wird ausschließlich im
  CLI-Worker; Parallelität klein, Timeout kurz.
- **Last auf Shared Hosting** (konsoleH): Drosselung (Parallelität 2,
  Pause, `--max-time`) und Abbruch, wenn die Antwortzeiten steigen.
- **Doppelte Volläufe** (Flush + Warmup im selben Deploy): unkritisch, da
  beide nur `last_crawled_at` leeren; nur `CacheWarmupEvent` standardmäßig
  aktiv.
- **Hook-API**: `clearCachePostProc` kann in einer späteren Version durch
  ein Event ersetzt werden — gekapselt in einer Klasse, leicht umzustellen.
- **Große Sitemaps**: Abgleich in Batches (Bulk-Insert), Speicher
  begrenzen.
- **Statistiken/Analytics**: eigener User-Agent, damit Crawler-Aufrufe
  ausgefiltert werden können.

### Validierungsansatz

- PHPStan/Lint ohne Befund; Unit-Tests für Sitemap-Parser und
  Fälligkeit/Reihenfolge,
  sobald P23 (testing-framework) steht, bis dahin CLI-Prüfung.
- Lokal (KIST-Kopie): `crawler:sync`, `crawler:run`, Bericht im
  Backend-Log und per CLI prüfen; Seite per MCP ändern → URL fällig mit
  `priority = 1`; künstliche 404 in der Sitemap → nach 3 Versuchen
  zurückgestellt und im Bericht.
- Staging (nur auf Anweisung): Deploy, Scheduler-Lauf, Bericht,
  Basic Auth.

# Tasks

### Task 1: Plan
Plan abstimmen, Key Decisions 1–10 und Offene Punkte O1–O5 klären.

### Task 2: Paket-Grundgerüst
Repository (Nutzer), Metadaten, Tabelle, Einbindung in die Vorlage im
Entwicklungsmodus (`packages/ps14_crawler`).

### Notizen Task 2

- Entwickelt wird in der KIST-Kopie (Nutzer 2026-12-01):
  `~/www/kist-escherich-com-v14/packages/ps14_crawler`, Branch
  `feature/crawler` in KIST und im Paket. KIST hat Scheduler, eine echte
  Sitemap (Seiten, News, Produkte) und Staging mit Basic Auth.
- Erster Commit direkt auf `main` des leeren Repos (Grundgerüst), weitere
  Tasks auf `feature/crawler` im Paket.
- Zusätzlich zur URL-Tabelle eine Lauf-Tabelle `tx_ps14crawler_run`
  (`run_id`, `source`, `site`, `started_at`, `completed_at`,
  `url_count`, `error_count`) — Laufbeginn für die `sys_log`-Auswertung.
- `composer.json`/`composer.lock`/`settings.php` in KIST bleiben bis zum
  Release uncommittet (Path-Eintrag, `lint:composer-lock`); der
  VCS-Eintrag kommt mit dem ersten Tag (leeres Repo).

### Task 3: Sitemap-Sammler und URL-Tabelle
`SitemapUrlCollector`, `UrlRepository`, `crawler:sync`,
`crawler:invalidate`,
`ModifyUrlsEvent`.

### Notizen Task 3

- Sitemap je Sprache: `<Sprach-Basis>/sitemap.xml`, Index rekursiv (max.
  3 Ebenen), gzip. Verschachtelte Sitemaps und Seiten-URLs nur vom Host der
  Sprach-Basis.
- Schlägt eine Sitemap fehl, bleibt die Sprache unverändert (kein Löschen
  auf unvollständiger Liste); `crawler:sync` endet dann mit Fehlercode.
- `page_uid` über `SiteMatcher` + Page-Router; News/Produkte zeigen auf die
  Detailseite. KIST: 259 (de) / 258 (en) URLs, alle aufgelöst.
- Abweichung: Basic Auth sitzt in `Http\RequestOptions` und gilt auch für
  Sitemap-Abrufe (sonst scheitert `crawler:sync` auf Staging). Der
  geplante Listener auf `BeforeUrlCrawledEvent` entfällt; das Event bleibt
  für Anpassungen je URL.
- `ModifyUrlsEvent` ohne Priorität (Priorität entsteht nur beim
  Fällig-Machen).
- Wird eine URL von einem späteren Auslöser erneut fällig, übernimmt sie
  dessen `run_id`/`source` (der letzte Auslöser zählt); `priority` bleibt.
- Geprüft: erneuter Sync (0 neu), Entfernen einer nicht mehr gelisteten URL,
  `--page`/`--priority`/`--source`, unbekannte Site/Quelle.

### Task 4: Worker
`Crawler` (Guzzle-Pool, Drosselung, Lock, Retry), `crawler:run`,
`BeforeUrlCrawledEvent`, `AfterUrlCrawledEvent`, Basic-Auth-Listener.

### Notizen Task 4

- `crawler:run --limit=100 --max-time=50 [--concurrency] [--site]`:
  Lock `ps14_crawler_run` (LockFactory, nicht blockierend), verwaiste
  `running`-Einträge nach `max(300 s, 3 × timeout)` zurück auf `idle`,
  Abarbeitung in Paketen (`concurrency × 5`), danach Zeitprüfung.
- Guzzle-Pool über `GuzzleClientFactory` (Core, `@internal`; nötig für
  asynchrone Requests mit der TYPO3-HTTP-Konfiguration), Pause per
  Guzzle-Option `delay`, Dauer über `on_stats`, keine Weiterleitungen.
- Ergebnis: 2xx/3xx/4xx sind endgültig (`last_crawled_at` = jetzt,
  `priority` = 0); Netzwerkfehler, 5xx, 429 → Wiederholung nach 1/5/15 min,
  nach `maxAttempts` endgültig bis zum nächsten `maxAge`.
- Reihenfolge `priority DESC, last_crawled_at ASC` setzt NULL-zuerst von
  MySQL/MariaDB voraus (alle ps14-Projekte).
- KIST lokal: kalt ~1 s je Seite, danach warm ~0,05 s; ~10 URLs in 6 s bei
  Parallelität 2 → ~500 URLs in 5–6 Scheduler-Minuten.
- Geprüft: zweiter paralleler Lauf (Lock), verwaiste Einträge, 404
  (endgültig), Verbindungsfehler (Wiederholung, nach 3 Versuchen
  endgültig), `--max-time`.
- Offen aus den Risiken: automatisches Bremsen bei steigenden
  Antwortzeiten — nicht umgesetzt (Drosselung über Parallelität/Pause).

### Task 5: Auslöser
`CacheWarmupEvent`-Listener, `clearCachePostProc`-Hook, Scheduler-Beispiel.

### Notizen Task 5

- `CacheTriggerListener`: `CacheWarmupEvent` (Gruppe `pages`, Standard an)
  und `CacheFlushEvent` (Standard aus) → `TriggerService::all()`: Sitemaps
  abgleichen, alles fällig (`deploy`/`flush`). Fehler nur ins Log (Kanal
  `ps14_crawler`), `cache:warmup` scheitert nie am Crawler.
- Beim Deploy läuft `cache:warmup` im neuen Release, bevor es live ist —
  der Sitemap-Abgleich liest also noch die Sitemap des alten Releases.
  Neue Seiten kommen spätestens mit dem nächtlichen `crawler:sync`.
  Ohne Basic-Auth-Variablen scheitert der Abgleich auf Staging (Log), das
  Fällig-Machen der bekannten URLs läuft trotzdem.
- `ClearCacheHook` (`clearCachePostProc`, öffentlicher Service):
  - Datensatz gespeichert: Seiten aus den Tags `pageId_<uid>` und
    TSconfig `clearCacheCmd` → URLs dieser Seiten fällig mit Priorität.
  - `clear_cacheCmd`: `all`/`pages` → alles fällig (`flush`, ohne
    Sitemap-Abgleich, Web-Request bleibt schnell); Seiten-uid /
    `cachetag:pageId_<uid>` → diese Seite.
  - Je Request wird jede Seite nur einmal fällig gemacht; ein Lauf wird nur
    angelegt, wenn URLs betroffen sind.
- Geprüft per MCP: Seitencache von [256] leeren, Inhaltselement [414]
  ändern (und zurücksetzen) → beide Sprach-URLs von [256] fällig mit
  Priorität; `pages` → 517 URLs (`flush`); `cache:warmup` → Abgleich +
  517 URLs (`deploy`); `cache:flush` ohne Wirkung (Option aus).
- Scheduler-Beispiel im Readme (`crawler:run` jede Minute, `crawler:sync`
  nächtlich); Anlage in KIST mit Task 8.

### Task 6: Bericht
`AfterCrawlCompletedEvent`, `crawler:report`, `sys_log`-Auswertung,
Aufräumen alter Einträge.

### Notizen Task 6

- Ein Lauf ist abgeschlossen, wenn keine seiner URLs mehr
  `last_crawled_at IS NULL` hat (auch keine wartende Wiederholung).
  `crawler:run` prüft das am Ende jedes Aufrufs (`ReportService`).
- Bericht: nicht-2xx-URLs, 5 langsamste URLs, Durchschnitt, `sys_log`-Fehler
  seit Laufbeginn (`error > 0` oder Level error+, ohne eigenen Kanal,
  gruppiert nach Meldung) — aus allen Quellen, nicht nur vom Crawler.
- Ausgabe: `sys_log` direkt per QueryBuilder (Typ Extension, Kanal
  `ps14_crawler`, `error` 1 bei Problemen) — der Core-`LogEntryRepository`
  ist `@internal` und braucht einen Backend-User; Logdatei über den
  PSR-3-Logger (Konfiguration unter `LOG.ps14.crawler`, da der Kanal
  `ps14_crawler` als Komponente `ps14.crawler` aufgelöst wird);
  `crawler:report [--run] [--failing]`; `AfterCrawlCompletedEvent`.
- Abgeschlossene Läufe werden nach 30 Tagen gelöscht.
- KIST lokal: deutscher Volllauf (259 URLs + Test-404) in 1 min 16 s mit
  Parallelität 4. Fund: 284 PHP-Warnungen `Undefined array key
  "mediaQuery"` in `ps14_foundation` `PictureViewHelper.php:106` (Frontend,
  vor allem News-Detailseiten) — nicht Teil dieses Plans.
- Offen: Darstellung des Eintrags im Backend-Modul „Log“ vom Nutzer prüfen.

### Task 7: Release und Doku
Readme, `CLAUDE.md`, Skills; Squash nach `main`, Tag `14.0.0`.

### Notizen Task 7

- ps14-crawler: `feature/crawler` per Squash nach `main` (`1e20557`,
  Freigabe Nutzer), Branch gelöscht, Tag `14.0.0`. Push von `main` und Tag
  übernimmt der Nutzer.
- Vorlage (Entscheidung Nutzer 2026-12-01): `ps14/ps14_crawler` **und**
  `typo3/cms-scheduler` werden installiert. `composer.json` ist vorbereitet
  (VCS-Eintrag, `require`, Path-Version), aber erst nach dem Push mit
  `ddev composer update ps14/ps14_crawler typo3/cms-scheduler` und
  `composer.lock` zu committen (Tag muss auf GitHub liegen).
- Doku: `CLAUDE.md` (`ddev typo3 crawler:*` erlaubt), `.env.dist`
  (`PS14_CRAWLER_AUTH`), Skills `updating-typo3-projects` (Tasks, Cron,
  Basic Auth), `creating-typo3-projects` (offener Punkt Tasks/Cron),
  Pitfall in `migrating-typo3-projects` (warming → ps14_crawler).
- Die Scheduler-Tasks legt jedes Projekt selbst an (KIST: Task 8 per
  Post-SQL).
- Nach dem Push: `ddev composer update ps14/ps14_crawler typo3/cms-scheduler`
  (14.0.0 aus GitHub, scheduler v14.3.10), `extension:setup`; Vorlage:
  `crawler:sync` 29 (de) / 18 (en) URLs, `crawler:run` 5 × OK, `/de/` und
  `/typo3/` HTTP 200, Lint ohne Befund.

### Task 8: KIST übernehmen
Paket in `kist-escherich`, Tasks [5]/[6] per Post-SQL ersetzen, lokale
Prüfung, Staging nur auf Anweisung; P26 schließen.

### Notizen Task 8

- KIST: `main` der Vorlage gemergt, `ps14/ps14_crawler` 14.0.0 aus GitHub
  (Entwicklungs-Clone nach `temp/ps14_crawler-clone`).
- Tasks per Upgrade-Wizard in `ps14_site` statt Post-SQL (Entscheidung
  Nutzer: Wizard nur in KIST): `ps14Site_crawlerSchedulerTasksMigration`
  löscht `warming:cachewarmup` und legt `crawler:run` (jede Minute,
  `--limit=100 --max-time=50`) und `crawler:sync` (03:15) an. Er wartet,
  bis der Core-Wizard `schedulerDatabaseStorageMigration` alle v12-Tasks
  konvertiert hat. `parameters`/`execution_details` sind json-Spalten —
  Arrays übergeben, keine kodierten Strings (sonst doppelt kodiert).
- Lokal geprüft: Wizard (Tasks [9]/[10]), `scheduler:run --task=9 -f`
  ohne Fehler, fällige URLs abgearbeitet.
- Staging/Produktion (nur auf Anweisung): Deploy führt den Wizard über
  `update-system.sh` aus; Cron für `scheduler:run` und
  `PS14_CRAWLER_AUTH=user:password` in `shared/.env` (Staging) richtet der
  Nutzer ein. KIST nutzt seit dem Nachtrag `ps14_crawler` 14.0.1.

### Nachtrag 2026-12-01

- Basic Auth (Nutzer): eine Variable `PS14_CRAWLER_AUTH=user:password` im
  selben Format wie `KIST_PDF_CAPTURE_AUTH` statt zwei Variablen; getrennt
  am ersten Doppelpunkt. Release `14.0.1` (vor dem ersten Einsatz, daher
  als Fix).
- Site Settings (Nutzer): bleibt bei der Extension-Konfiguration — fast
  immer nur eine Site je Installation.

# Status

| Task | Stand | Commit |
|------|-------|--------|
| 1 Plan | erledigt 2026-12-01: O1–O5 geklärt, Decisions 1–10 freigegeben | siehe Commit |
| 2 Grundgerüst | erledigt 2026-12-01 (Entwicklung in KIST) | ps14-crawler `98541f0`, KIST `60627e2` |
| 3 Sitemap und URL-Tabelle | erledigt 2026-12-01 | ps14-crawler `1c90663` |
| 4 Worker | erledigt 2026-12-01 | ps14-crawler `918db4e` |
| 5 Auslöser | erledigt 2026-12-01 | ps14-crawler `3a793fa` |
| 6 Bericht | erledigt 2026-12-01 | ps14-crawler `7e545f2` |
| 7 Release und Doku | erledigt 2026-12-01: Release `14.0.0` (gepusht), Doku `e0069ec`, Installation in der Vorlage | siehe Commit |
| 8 KIST | erledigt lokal 2026-12-01 (Branch `feature/crawler` in KIST) | siehe Commit |
