# Requirements

### Überblick & Ziel

Schritt 2, Punkt 10 der KIST-Migration
([kist-v14-functionality.md](kist-v14-functionality.md), Entwurf Schritt 2,
Features E6–E8 in [feature-inventory-kist.md](feature-inventory-kist.md)):
die übrigen Fremd-Extensions und Core-Systemextensionen von v12 prüfen,
übernehmen oder ersetzen — Cache-Warmup (`warming` mit `sitemap_locator`
und `typed_extconf`), URL-Pfade ohne Elternseiten (`masi`), Scheduler,
Redirects, Reports, Admin-Panel; `scriptmerger` und `ps14_theme` entfallen.

- Stand: 2026-12-01, Entscheidungen 1–7 vom Nutzer (warming zurückgestellt),
  Tasks 2 und 3 umgesetzt
- Quelle: v12-Code (`~/www/kist-escherich-com`), `PackageStates.php` und
  `settings.php` von v12, lokale Datenbank nach `ddev pull prod-v12` und
  `ps14-migrate` (2026-11-29), Packagist (2026-11-29).

### Bestandsaufnahme

**Fremd-Extensions v12 → v14:**

| Extension (Paket) | v12 | neueste Version | TYPO3 14 | Einsatz in KIST |
|---|---|---|---|---|
| `warming` (`eliashaeussler/typo3-warming`) | 4.6.0 | 5.3.7 | ja (`~13.4.5 \|\| ~14.3.0`) | Cache-Warmup über die Sitemap: Toolbar und Seitenbaum im Backend, Scheduler [5] „Deutsche Seiten“ (07:00/19:00) und [6] „Englische Seiten“ (07:15/19:15), Command `warming:cachewarmup`, Site 1, Limit 0 (alle) |
| `sitemap_locator` (`eliashaeussler/typo3-sitemap-locator`) | 0.2.1 | 1.3.4 | ja (`~13.4.0 \|\| ~14.3.0`) | Abhängigkeit von `warming` (Sitemap der Site finden) |
| `typed_extconf` (`mteu/typo3-typed-extconf`) | 0.2.6 | 1.4.0 | ja (`~13.4.35 \|\| ~14.3.7`) | Abhängigkeit von `warming` (typisierte Extension-Konfiguration) |
| `masi` (`b13/masi`) | 3.0.0 | 3.1.0 | ja (`^12.4 \|\| ^13.0 \|\| ^14`) | Feld `pages.exclude_slug_for_subpages`: 31 Seiten (z. B. [56] „Absaugung & Steuerung“ → Unterseite `/produkte/reinigung/absauggeraete` ohne `absaugung-steuerung`) |
| `scriptmerger` (`sgalinski/scriptmerger`) | 9.0.0 | – | – | CSS/JS-Zusammenfassung; in v14 durch Vite ersetzt (Schritt 1) |
| `ps14_theme` | 2.0.0 | – | – | leer (nur `Resources/`), in v14 ohne Funktion |

**warming-Konfiguration (v12, `settings.php` → `EXTENSIONS.warming`):**
Crawler `ConcurrentUserAgentCrawler`, verbose `OutputtingUserAgentCrawler`,
Limit 250, Doktype 1, Toolbar und Seitenbaum an, `clientOptions` mit
Basic-Auth-Zugangsdaten (Staging-Schutz) — **die Zugangsdaten werden nicht
übernommen**, sondern je Umgebung aus `.env` gesetzt.

**Core-Systemextensionen** (v12 aktiv, in v14 `composer.json` nicht
enthalten):

| Systemextension | v12 | v14 | Hinweis |
|---|---|---|---|
| `scheduler` | aktiv | fehlt | 4 Tasks in der Datenbank: [3] `FileStorageIndexingTask` (deaktiviert), [4] `ke_search:indexing` (Punkt 8), [5]/[6] `warming:cachewarmup` |
| `redirects` | aktiv | fehlt | 676 Redirects in `sys_redirect` (Hosts: `staging-v12…` 345, `staging…` 290, `kist-escherich.local` 27, `www…` 10, `*` 4); dazu ~470 Redirects aus der `.htaccess` (G2, Punkt 11) |
| `reports` | aktiv | fehlt | Berichte/Statusbericht im Backend |
| `adminpanel` | aktiv | fehlt | Admin-Panel im Frontend |
| `extensionmanager` | aktiv | fehlt | im Composer-Modus nur Anzeige |

### Scope

- `warming` 5.x mit Abhängigkeiten, Konfiguration je Umgebung,
  Scheduler-Tasks.
- `masi` 3.1 (Feld und Verhalten wie v12, Slugs unverändert).
- Core: `scheduler`, `redirects`, `reports`, `adminpanel` (Entscheidung je
  Extension).
- Entfernen der Altlasten `scriptmerger`/`ps14_theme` aus der Datenbank
  (Konfiguration, falls vorhanden).

Nicht im Scope: die Redirects aus der `.htaccess` und die Bereinigung der
Redirect-Hosts (Punkt 11 „Infrastruktur“), ke_search-Task (Punkt 8).

### Key Decisions (Nutzer 2026-12-01)

1. **warming: zurückgestellt**. Keine Übernahme, weil die Extension zwei
   weitere Extensions mitbringt (`sitemap_locator`, `typed_extconf`).
   Gewünscht ist stattdessen eine regelmäßig abgearbeitete Queue auf Basis
   der `sitemap.xml`; der Nutzer hat dazu eigene Ideen → eigener Plan
   später. Bis dahin kein Cache-Warmup (nach dem Deploy läuft
   `cache:warmup` für die Systemcaches).
2. **masi übernehmen** (`b13/masi:^3.1`): 31 Seiten nutzen das Feld; die
   gespeicherten Slugs ändern sich nicht.
3. **Scheduler übernehmen** (`typo3/cms-scheduler`): für ke_search und
   `kist:pdf:cleanup` (P25), später für die Warmup-Queue. Die
   deaktivierte Task [3] wird per Post-SQL entfernt, `kist:pdf:cleanup`
   kommt täglich dazu. Die warming-Tasks [5]/[6] bleiben unverändert, bis
   über warming entschieden ist (Diskussion nach diesem Feature). Ausführung
   auf den Servern per Cron (`scheduler:run`, Punkt 11).
4. **Redirects übernehmen** (`typo3/cms-redirects`): Datensätze sind schon
   in der Datenbank; Hosts und `.htaccess`-Redirects in Punkt 11.
5. **Reports, Admin-Panel, Extension-Manager: entfallen**.
6. **Nur im KIST-Projekt**; ob masi, Scheduler und Redirects in die Vorlage
   kommen, wird getrennt entschieden.
7. **ps14_theme entfällt**. **scriptmerger: kein Ersatz** (bestätigt
   2026-12-01): TYPO3 14 hat das Zusammenführen und Komprimieren
   von CSS/JS aus dem Core entfernt (Breaking #108055) und empfiehlt einen
   Bundler. In v14 übernimmt das Vite beim Build (zusammengeführt,
   minifiziert, mit Hash im Dateinamen); das kritische CSS steht inline,
   Modul-CSS lädt `vite:asset` nur auf Seiten mit dem Modul. Komprimierung
   (gzip/Brotli) macht der Webserver; HTTP/2 und gzip sind auf dem
   Hosting aktiv (geprüft 2026-12-01). Reste in `sys_registry` bzw. der
   Extension-Konfiguration nur nach Rückfrage per Post-SQL entfernen.

### Risks

- warming 5 kann Konfigurationsschlüssel und Crawler-Klassen umbenannt
  haben — v12-Werte nicht ungeprüft übernehmen.
- Scheduler-Tasks aus v12 enthalten serialisierte Objekte mit alten
  Klassennamen; ggf. neu anlegen statt migrieren.
- Redirects mit Staging-Hosts greifen in Produktion nicht — kein Risiko,
  aber Altlast (Punkt 11).

### Validierungsansatz

- `ddev typo3 extension:list`, Schema-Update ohne offene Änderungen.
- `warming:cachewarmup` lokal für de/en ohne Fehler, Anzahl gecrawlter URLs
  gegen die Sitemap.
- masi: Slug einer neuen Unterseite unter [56] ohne Elternsegment
  (Test in einer Kopie / per Backend durch den Nutzer).
- Scheduler-Modul: Tasks lauffähig; Redirects-Modul zeigt die Datensätze.

# Tasks

### Task 1: Plan
Bestandsaufnahme, Entscheidungen 1–7 (Nutzer 2026-12-01).

### Task 2: Core-Systemextensionen
`scheduler` und `redirects` installieren, Schema, Tasks prüfen
(warming-Tasks entfernen nach Rückfrage).

### Task 3: masi
Installation, Feld und Slug-Verhalten prüfen.

### Task 4: warming (entfällt)
Zurückgestellt (Entscheidung 1), eigener Plan für eine Warmup-Queue.

### Task 5: Bereinigung und Doku
Altlasten `scriptmerger`/`ps14_theme`, Plan, Optimierungsliste,
Skill-Learnings, Merge nach Freigabe.

# Status

| Task | Stand | Commit |
|---|---|---|
| 1 Plan | Entscheidungen 2026-12-01 | – |
| 2 Core-Systemextensionen | erledigt 2026-12-01: `typo3/cms-scheduler` und `typo3/cms-redirects` 14.3.10, Set `typo3/redirects` vor `foundation/settings`; Wizard `schedulerDatabaseStorageMigration` stellt die 4 Tasks um (läuft beim Go-live mit `ps14-migrate`); 676 Redirects, Stichprobe 307 wie live. Post-SQL `0040_scheduler_tasks.sql`: Task [3] gelöscht, Task `kist:pdf:cleanup` täglich 03:30 (P25), läuft mit dem nächsten `ps14-migrate`. warming-Tasks [5]/[6] bleiben bis zur Entscheidung zu warming (Diskussion nach diesem Feature) | siehe Commit |
| 3 masi | erledigt 2026-12-01: `b13/masi` 3.1.0, 31 Seiten mit `exclude_slug_for_subpages`, URL `/de/produkte/reinigung/absauggeraete` 200. Slug einer neuen Unterseite vom Nutzer im Backend geprüft (2026-12-01); Recht `pages:exclude_slug_for_subpages` hat Gruppe [4] schon aus v12 | siehe Commit |
| 4 warming | zurückgestellt, eigener Plan | – |
| 5 Bereinigung und Doku | erledigt 2026-12-01: Reste von `scriptmerger`/`ps14_theme` nur zwei harmlose Einträge `extensionDataImport` in `sys_registry` (bleiben, kein Post-SQL); Warmup-Queue als P26 in der Optimierungsliste | siehe Commit |
