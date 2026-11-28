# Requirements

### Überblick & Ziel

Schritt 2, Punkt 6 der KIST-Migration
([kist-v14-functionality.md](kist-v14-functionality.md), Entwurf Schritt 2,
Feature E1 in [feature-inventory-kist.md](feature-inventory-kist.md)):
News und Events (`georgringer/news` mit der KIST-Erweiterung
`ps14_kist_news`, v12) auf v14 heben — Listen „News & Presse“ und
„Messen & Events“, Detailseite, ausgewählte News, Event-Typ mit
Datum/Uhrzeit/Ort, Karten-Layouts, Breadcrumb, Robots-Steuerung, Sitemap,
LinkHandler und sprechende URLs. In v14 ist heute keine News-Extension
installiert; Templates, TypoScript und SCSS sind seit Schritt 1 geparkt.

- Stand: 2026-11-27
- Quelle der Zahlen: lokale Datenbank nach `ddev pull prod-v12` und
  `ps14-migrate` (2026-11-26), nur nicht gelöschte Datensätze.

### Bestandsaufnahme

**Code v12** (`~/www/kist-escherich-com/public/typo3conf/ext/`):

| Teil | Inhalt |
|---|---|
| `news` 13.0.2 | Plugins bereits als CTypes (`news_pi1`, `news_newsdetail`, `news_newsliststicky`, `news_newsselectedlist`), Proxy-Klassen-Generator für das Modell |
| `ps14_kist_news` (`Ps14\KistNews`) | Felder `tx_kist_news_*` an `tx_news_domain_model_news`: `no_detail`, `location`, `event_startdate`/`enddate` (`date`), `event_starttime`/`endtime` (`time`), `layout` (0–4) |
| Modell | `News` (Typ 0) und `Event` (Typ 3, neuer News-Typ) per Extbase-`subclasses`; `Event::getFormattedEventDate()` (Datumsbereiche über `DateFormatter::strftime`) |
| TCA | Typ 3 „Event“ (eigenes `showitem`: Datum, Ort, Layout, Link `internalurl`, `no_detail` Standard 1), Paletten, `fal_media` max. 1 mit Crop-Varianten (`Ps14\Site\Service\TcaService`), RTE `ps14Default` |
| DataHandler-Hook | kopiert `event_startdate` nach `datetime` (Sortierung), per Raw-SQL |
| Event-Listener | `NewsDetailActionEvent`: Detailseite 248 ist `no_index`, bei `no_detail = 0` wird `index, follow` gesetzt |
| `BreadcrumbProcessor` | hängt den News-Titel an die Breadcrumb (Bedingung `tx_news_pi1/news`, `$GLOBALS['TSFE']`) |
| TypoScript / TSconfig | `config.recordLinks.txNews` (Detail 248), LinkHandler `txNews`, `TCAdefaults` unter 246 (Layout 1) und 249 (Typ 3, Layout 1) in `ps14_site/page.tsconfig` |
| `ps14_site` (v12) | `News.{constants,setup}.typoscript` (Sitemap, Template-Pfade, `checkPidOfNewsRecord = 0`, Bildgrößen `detail`/`card`, Sitemap ohne Typ 1–3 und ohne `no_detail`), Templates `List`, `Detail`, `SelectedList`, Partials `List/Item` (Karten-Varianten je Layout), `Detail/Media*`, `news.scss` |
| Routing | `routeEnhancers.News` in der Site-Konfiguration (Extbase, `path_segment`) |

**Daten:**

| Was | Anzahl |
|---|---|
| News (Typ 0, Ordner 246) | 30 + 30 en |
| Events (Typ 3, Ordner 249) | 12 + 11 en, alle `no_detail = 1`, 23 mit Startdatum (2025-05-20 bis 2027-11-16) |
| Layout | 0: 20, 2: 40, 3: 23 |
| Bilder (`fal_media`) | 83 |
| Kategorien (MM) | 69 |
| Tags, Links, verwandte News | 0 |
| `news_pi1` | 380 (News & Presse [96], Ordner 246, Detail 248, 24 Einträge) + en 436 |
| `news_newsdetail` | 381 (Meldung [248]) + en 437 |
| `news_newsliststicky` | 387 (Messen & Events [97], Ordner 249, `datetime` aufsteigend, 20 Einträge) + en 442 |
| `news_newsselectedlist` | 384, 388 (News 76, Seite „Navigation“ [186] unter „Referenzierte Inhalte“, eingebunden als Navigation Content `pages.tx_foundation_navigation_content` im Mega-Menü: 388 unter „Unternehmen“ [77], 384 unter „Technologien“ [134]) + en 2467, 2468 |

**In v14 geparkt (Schritt 1):** `ps14_site`
`Configuration/TypoScript/Extensions/Step2/News.{constants,setup}.typoscript`
(mit `/assets/…`-Pfaden), `Resources/Private/Extensions/News/` (Templates,
Partials, Layouts wie v12, Labels aus `EXT:ps14_kist_news` und `EXT:xo`),
`Assets/Scss/modules/news.scss` (Vite-Entrypoint). Kein `routeEnhancers`
in `config/sites/ps14/config.yaml`.

**Ziel-Version:** `georgringer/news` 14.1.2 (`typo3/cms-core ^13.4.20 ||
^14.0`).

### Scope

- News-Extension installieren, KIST-Erweiterung portieren (Felder, Typ
  Event, Modelle, Listener, Breadcrumb, Hook), Templates im v12-Markup,
  Routing, Sitemap, LinkHandler, TSconfig-Vorgaben, Datenmigration.
- Optimierungen R2 (Labels in Sprachdateien) und R5 (Vite statt
  `/assets/…`) für die News-Dateien
  ([kist-v14-optimizations.md](kist-v14-optimizations.md)).

Nicht im Scope: neue Funktionen, Umbau der Karten-Layouts.

### Key Decisions (entschieden 2026-11-27)

1. **News 14:** `ddev composer require georgringer/news:^14.1`; Site Set
   von news (falls vorhanden) in `config/sites/ps14/config.yaml`,
   PIDs in `settings.yaml`; Anpassungen in
   `ps14_site/Configuration/TypoScript/Extensions/News.setup.typoscript`.
2. **Eigene Extension `kist_news`** im KIST-Hauptrepo
   (`packages/kist_news`, analog `kist_contact`): Composer-Paket
   `kist/news`, Namespace `Kist\News`. Sie enthält alles, was news erweitert
   (TCA, Modelle, Listener, Breadcrumb, Hook); `ps14_site` bleibt ohne
   Abhängigkeit zu news. Versioniert wie `ps14_site` (Ausnahme in
   `.gitignore`, Path-Install, keine Releases).
3. **Felder auf `tx_kistnews_*` umbenennen** (Konvention des Keys
   `kist_news`, konsistent mit `kist_contact`): Pre-SQL des Projekts
   (`config/migration/sql/pre/`) benennt vor dem Schema-Update die sieben
   Spalten `tx_news_domain_model_news.tx_kist_news_*` per `CHANGE COLUMN`
   um (`no_detail`, `location`, `event_startdate`, `event_enddate`,
   `event_starttime`, `event_endtime`, `layout`); `TCAdefaults` und
   Sitemap-`additionalWhere` nutzen die neuen Namen.
4. **Modelle:** `News` (Typ 0) und `Event` (Typ 3) über Extbase
   `subclasses` in `Configuration/Extbase/Persistence/Classes.php`; kein
   Proxy-Klassen-Generator, falls news 14 die Subklassen auflöst (in Task 3
   prüfen, sonst Proxy beibehalten).
5. **TCA modern:** Event-Datum/-Uhrzeit als `type => 'datetime'` mit
   `dbType` `date`/`time`, Checkbox `type => 'check'`, Labels in
   `locallang_tca.xlf` (en/de).
6. **Hook:** `processDatamap_afterDatabaseOperations` bleibt (für
   DataHandler gibt es kein PSR-14-Event), aber mit QueryBuilder statt
   Raw-SQL.
7. **Listener** per `#[AsEventListener]`; **Breadcrumb** als DataProcessor
   mit Request statt `$GLOBALS['TSFE']` (Anbindung an die v14-Breadcrumb
   in Task 4 prüfen).
8. **Datumsformat:** `IntlDateFormatter` bzw. `DateFormatter::format()`
   statt `strftime` (Ausgabe wie v12).
9. **Templates in `ps14_site`** (`Resources/Private/Extensions/News/`, Key
   `110`, Regel `third-party-extensions.md`), Labels in
   `ps14_site.messages`, CSS per `vite:asset` im Template.
10. **Routing** `routeEnhancers.News` in `config/sites/ps14/config.yaml`
    (wie v12, `limitToPages: [248]`).
11. **TSconfig:** LinkHandler und `TCAdefaults` (246/249) in
    `kist_news/Configuration/page.tsconfig`.
12. **Datenmigration:** Upgrade-Wizards von news (13 → 14) über
    `ps14-migrate`; keine eigene Migration nötig, die CTypes gibt es
    bereits.
13. **Keine Beispielseite:** Listen, Detail und Events liegen auf den
    echten Seiten [96], [97], [248].

### Risks

- news 14 ändert Templates/ViewHelper (`n:link`, Paginierung) — geparkte
  v12-Templates müssen angepasst werden.
- Subklassen statt Proxy: Felder müssen in Liste und Detail ankommen.
- Detailseite `no_index`: Robots-Listener muss greifen, sonst fallen die
  News aus dem Index.
- Spalten `date`/`time`: Schema-Update darf die Werte nicht verändern.
- Umbenennung: Pre-SQL muss vor dem Schema-Update laufen, sonst legt TYPO3
  leere `tx_kistnews_*`-Spalten an (Werte nach der Migration prüfen).

### Validierungsansatz

- `ps14-migrate` auf frischem Dump; Anzahl News/Events/Elemente.
- Vergleich mit live (de/en): News & Presse [96], Messen & Events [97],
  ausgewählte News im Mega-Menü (Unternehmen [77], Technologien [134]),
  zwei Detailseiten (URL, Breadcrumb, `robots`), Event-Datumsformate
  (Tag-, Monats-, Zeitbereich), ausgewählte News, `sitemap.xml`.
- Backend: News und Event anlegen/öffnen, Vorgaben unter 246/249,
  LinkHandler im RTE.

# Tasks

### Task 1: Plan
Bestandsaufnahme, Entscheidungen, Einbindung von 384/388 (Navigation Content im Mega-Menü).

### Task 2: Installation und Extension
`georgringer/news` 14, Site Set/Settings, `packages/kist_news`
(Metadaten, Path-Install, Linter), TCA, Labels, TSconfig, Pre-SQL
(Umbenennung `tx_kist_news_*` → `tx_kistnews_*`). Danach
`ddev snapshot`, `ddev pull prod-v12`, `ps14-migrate`, Zahlen prüfen.

### Task 3: Modelle und Logik
Modelle (Subklassen), Datumsformat, Hook, Robots-Listener, Breadcrumb.

### Task 4: Frontend
TypoScript (`News.setup.typoscript`), Templates/Partials (v12-Markup,
news 14), Labels, `vite:asset`, Routing, Sitemap, LinkHandler.

### Task 5: Vergleich mit live
Validierungsansatz; erneuter Pull nur bei Änderungen an der Migration.

### Task 6: Bereinigung und Doku
Step2-Dateien, Optimierungen R2/R5 abhaken, Plan, Merge.

# Status

| Task | Stand | Commit |
|---|---|---|
| 1 Plan | erledigt 2026-11-27: Entscheidungen 1–13 (eigene Extension `kist_news`, Umbenennung `tx_kistnews_*`), 384/388 im Mega-Menü | siehe Commits |
| 2 Installation und Extension | erledigt 2026-11-27: `georgringer/news` 14.1.2 (Ext-Konfiguration wie v12), Set `georgringer/news` + Settings (`news.pages.detail`/`news.preview.page` 248), `routeEnhancers.News` (`limitToPages` 248), `packages/kist_news` (TCA modern, Typ 3 Event, Labels, TSconfig inkl. LinkHandler `txNews` wie v12 — 2 Inhaltselemente nutzen ihn), Pre-SQL `0030_news_rename_to_kistnews`. Snapshot `before-news-migration-20261127`, Pull + `ps14-migrate` OK: 30+30 News, 12+11 Events (alle mit Startdatum), Layouts 0/2/3 = 20/40/23 | 6419dca |
| 3 Modelle und Logik | erledigt 2026-11-27: Subklassen `Kist\News\Domain\Model\News` (0) / `Event` (3) über `Classes.php` (kein Proxy nötig), `EventDateFormatter` (ICU statt `strftime`), `EventDateHook` (QueryBuilder), `NewsDetailListener` (`#[AsEventListener]`), `BreadcrumbProcessor` (Request statt TSFE, `public: true`). Nicht getestet: Hook beim Speichern (Backend, MCP nach dem Pull nicht erreichbar) | siehe Commits |
| 4 Frontend | erledigt 2026-11-27: `ps14_site/Extensions/News.setup.typoscript` (Key 110, Set-Setup per `@import`, siehe Offene Punkte), Labels R2 in `ps14_site.messages` (`news.readmore`, `news.related`, `news.date-pattern`, `news.month-pattern`), `vite:asset` (news, downloads), toter Abschnitt `ALT` im Detail-Template entfernt, Sitemap wie v12 (ohne Set `georgringer/news-sitemap`) | siehe Commits |
| 5 Vergleich mit live | erledigt 2026-11-27 (ohne Backend): News & Presse [96] und Messen & Events [97] de/en identisch (Sortierung, Event-Datumsformate, Layouts; nur Pfade der verarbeiteten Bilder und ±1 px Bildhöhe), ausgewählte News im Mega-Menü (384/388/2467/2468) identisch, Detailseite de/en identisch (Robots `index, follow`, Titel, Breadcrumb), News-Sitemap 30 Einträge wie live | siehe Commits |
| 6 Bereinigung und Doku | erledigt 2026-11-28: Step2-`News.*` entfernt (Task 2), R2/R5 für News abgehakt, Prüfung durch den Nutzer OK; Merge nach `kist-escherich` | siehe Commits |

### Offene Punkte (Entscheidung Nutzer)

- **`sys_template` mit `clear = 3`** (wie in der Vorlage): löscht das TypoScript aller Site Sets. Entschieden 2026-11-27: KIST bleibt so (`@import` des news-Setups); die Vorlage stellt auf Site Sets um (Plan `site-sets-typoscript.md` auf `main`, Branch `feature/site-sets-typoscript`), danach `@import` hier entfernen.
- **Set `georgringer/news-sitemap`** nicht genutzt: es lädt `typo3/seo-sitemap`, dessen `PageTypeSuffix` (`sitemap.xml`) mit der statischen Route `/de/sitemap.xml` (Typ `uri`) eine Endlosschleife bildet (alle PHP-Worker belegt). Langfristig: statische Routen durch das Set ersetzen?
- Backend (News/Event anlegen, Vorgaben 246/249, LinkHandler, Hook `datetime`): MCP-Key nach dem Pull neu erzeugen.

