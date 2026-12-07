# Requirements

### Überblick & Ziel

Umstellung von www.kist-escherich.com von TYPO3 12 (`public_html/production`)
auf TYPO3 14 (`public_html/production-v14`). Grundlage sind Schritt 1 und
Schritt 2 der Migration ([kist-v14-functionality.md](kist-v14-functionality.md))
und das Werkzeug `ps14_migration` ([migration-tool.md](migration-tool.md)).

Ziele:

1. **Reproduzierbarer Ablauf**: Jeder Schritt des Go-live-Tags steht als
   Befehl im Plan und ist vorher auf Staging geprobt.
2. **Kurzer Inhaltsstopp**: Redakteure arbeiten bis zum finalen Pull in v12
   und ab der Freigabe in v14. Dazwischen ändert niemand Inhalte.
3. **Rückweg jederzeit**: v12 (Verzeichnis und Datenbank) bleibt unverändert
   bestehen. Zurück geht es durch Umstellen des Document Roots.
4. **Keine Daten verloren**: Inhalte, Dateien, Redirects, PDFs und
   Formulare sind nach der Umstellung vollständig.

- Stand: 2026-11-30, Entscheidungen 1–9 vorerst freigegeben (Nutzer). Probelauf noch nicht.
- Quellen: Pläne der Schritte 2.1–2.9, [deployment.md](deployment.md),
  `deploy.php`, `.ddev/providers/prod-v12.yaml`, `bin/sync-files.sh`,
  Skill `migrating-typo3-projects` (Abschnitt „Go-live and cleanup“).

### Bestandsaufnahme

| Bereich | Stand |
|---|---|
| Server | Hetzner Webhosting, ein Account (`kistae`), SSH Port 222. v12, Staging und künftige Produktion liegen auf demselben Server |
| v12 Produktion | `~/public_html/production`, Classic Mode, `fileadmin/` im Root, Datenbank extern (Zugang in `typo3conf/system/additional.php`) |
| v14 Staging | `~/public_html/staging-v14`, Release 15, Basic Auth. Lokaler migrierter Dump vom Nutzer eingespielt (2026-11-30), Frontend ohne Fehler |
| v14 Produktion | `~/public_html/production-v14` gibt es noch nicht. Host `production` in `deploy.php` ist eingetragen |
| Domain | `www.kist-escherich.com`. `baseVariant` mit `applicationContext == "Production"` in `config/sites/ps14/config.yaml` |
| Deploy | Artefakt lokal in DDEV gebaut, `bin/update-system.sh` im Release (`extension:setup`, `upgrade:run`, `cache:flush`, `cache:warmup`) |
| `.htaccess-production` | FcgidWrapper php84 und OPcache-Block eingetragen, beides noch ungetestet (auf Staging erprobt) |
| Daten | `ddev pull prod-v12` (DB + fileadmin), danach `ddev exec vendor/bin/ps14-migrate` (Pre-SQL, Schema, Wizards, Post-SQL, Referenzindex). `ps14_migration` ist nur `require-dev` und liegt nicht auf dem Server |
| Dateien | `bin/sync-files.sh production production-v14` (rsync auf dem Server, `_processed_`/`_temp_` ausgenommen) |
| PDFs | `kist:pdf:import` mit Export von Hashes und PDF-Ordner aus v12 ([kist-pdf.md](kist-pdf.md), „Ablauf beim Go-live“) |
| Beispielseiten | Unter „Modules“, fehlen nach jedem Pull. Beschrieben in `docs/examples/content-blocks.yaml` |
| in2mcp | `require` (auch auf der Produktion installiert). API-Keys hängen an `be_users` |

**Offene Schritte vor dem Go-live** (Blocker):

| Schritt | Stand | Ohne ihn fehlt … |
|---|---|---|
| 2.7 Formulare | zurückgestellt bis powermail 14 (erwartet Januar 2027), Plan-Entwurf auf `feature/forms` | Kontakt, Service & Support, Newsletter (12 Plugins) |
| 2.10 Weitere Extensions | nur geplant (`feature/extensions`): scheduler, redirects, reports, adminpanel, warming, masi | 676 Redirects, Scheduler-Tasks (warming, ke_search, `kist:pdf:cleanup`), `noindex` auf 31 Seiten (masi) |
| 2.11 Infrastruktur | offen: Backups, Cron, Mailversand der Produktion | Backups, Mails |
| 2.9 Task 2 | Export der PDFs der Produktion (nur lesend) | Entscheidung zur Hash-Prüfung |
| Optimierungen | [kist-v14-optimizations.md](kist-v14-optimizations.md), optional | – |

### Scope

**In Scope**:

- Probelauf auf Staging.
- Einrichtung der v14-Produktion (Datenbank, `shared/`, erster Deploy).
- Ablauf des Go-live-Tags und Rückweg.
- Kontrolle nach der Umstellung und Aufräumen danach.

**Out of Scope**:

- Die offenen Schritte 2.7, 2.10, 2.11 selbst (eigene Pläne). Dieser Plan
  prüft nur, ob sie erledigt sind.
- Optimierungsrunde (Schritt 2.12).
- Löschen von v12 (Verzeichnis, Datenbank), nur auf eigene Anweisung nach
  dem Rückweg-Fenster.

### Key Decisions (vorerst freigegeben 2026-11-30)

1. **Zeitpunkt** (Empfehlung: a):
   a) Go-live erst, wenn 2.7 (powermail 14), 2.10 und 2.11 erledigt sind,
   also frühestens Januar 2027.
   b) Früher mit Übergangslösung für Formulare (EXT:form, Plan-Entwurf
   `feature/forms`). Doppelte Arbeit, weil später powermail 14 kommt.
2. **Migration lokal, Dump auf den Server** (Empfehlung): Pull,
   `ps14-migrate --go-live` und Prüfungen laufen in DDEV. Auf den Server geht
   ein fertiger Dump. `ps14_migration` bleibt Entwicklungswerkzeug und kommt
   nie auf den Server.
3. **Umstellung über den Document Root** (Empfehlung): Die Domain bleibt auf
   demselben Server. In konsoleH zeigt `www.kist-escherich.com` danach auf
   `production-v14/current/public` statt auf `production`. Keine
   DNS-Änderung, Rückweg in Minuten.
4. **Inhaltsstopp**: Von der Ankündigung bis zur Freigabe ändern Redakteure
   nichts. Technisch sperrt die Datei `typo3conf/LOCK_BACKEND` das
   v12-Backend (nur Admins). Dauer laut Probelauf, Ziel: unter 4 Stunden.
5. **Beispielseiten lokal vor dem Dump anlegen** (Empfehlung): Nach dem
   finalen Pull legt Claude die Seiten per lokalem `in2mcp` aus
   `content-blocks.yaml` an. Sie kommen mit dem Dump auf die Produktion,
   `in2mcp-prod` ist nicht nötig. Seite „Modules“ mit `nav_hide` und
   `no_index`. Ersetzt die Option A aus [kist-content-blocks.md](kist-content-blocks.md).
6. **Probelauf auf Staging ist Pflicht**: Der gesamte Ablauf des Go-live-Tags
   läuft vorher auf Staging, mit Zeitmessung. Erst nach der Abnahme durch den
   Nutzer folgt ein Termin.
7. **Rückweg-Fenster**: v12 bleibt mindestens 4 Wochen unverändert.
   Innerhalb von 24 Stunden nach der Umstellung ist der Rückweg ohne
   Datenverlust möglich. Danach gehen Änderungen in v14 bei einem Rückweg
   verloren, also nur noch Fehler beheben statt zurückschalten.
8. **Lokale Daten nicht übertragen**: Vor dem Export werden lokale
   Testdaten geleert (`tx_kistpdf_document`, `sys_registry` Namespace
   `kist_pdf`). Nach dem Import erzeugt der Nutzer neue in2mcp-API-Keys auf
   der Produktion, falls dort MCP genutzt wird; sonst bleibt der Server aus.
9. **Aufräumen erst nach dem Rückweg-Fenster**: `composer remove --dev
   ps14/ps14_migration`, Projekt-Wizards, `config/migration/`,
   Elements-Tabelle (P9), Provider `prod.yaml` statt `prod-v12`. In einem
   eigenen Schritt mit Freigabe.

### Risks (mit Gegenmaßnahme)

| Risiko | Gegenmaßnahme |
|---|---|
| `extension:setup` beim Deploy ändert Spalten mit Daten (z. B. `record_type` → INT) | Im Probelauf `extension:setup --dry-run` auf dem migrierten Dump prüfen. Elements sind zu diesem Zeitpunkt migriert (Schritt 2.1) |
| Wizard bricht auf dem Server ab (Altspalten fehlen) | Wizards prüfen ihre Spalten (`d187f51`, `2e0d0ab`). Der migrierte Dump hat keine offenen Wizards: `upgrade:list` leer vor dem Export |
| Dateien und Datenbank passen nicht zusammen | Sync direkt nach dem Pull, beides im Inhaltsstopp |
| `.htaccess-production` (FcgidWrapper, OPcache) wirkt nicht | Erster Deploy der Produktion vor dem Go-live, Prüfung per CLI und über eine Vorschau (Task 3) |
| Mailversand (Formulare, Passwort-Reset) fehlt | Mail-Konfiguration in `shared/` (2.11), Testmail vor der Freigabe |
| Redirects fehlen → 404 bei alten URLs | 2.10 (EXT:redirects), Stichprobe der 676 Redirects und `site-audit` live gegen v14 (fehlende Seiten, geänderte Weiterleitungen) |
| PDFs werden massenhaft neu erzeugt (Credits) | Import der v12-PDFs vor der Freigabe, Budget, `kist:pdf:status` beobachten |
| Inhaltsstopp dauert länger als geplant | Zeitmessung im Probelauf, Termin außerhalb der Geschäftszeit, Abbruchkriterium: v12 bleibt live |
| Suchindex leer | `ke_search:indexing` vor der Freigabe |
| Zugangsdaten gelangen in Logs oder den Chat | Zugangsdaten nur in `shared/` (vom Nutzer), Claude liest dort nichts |

### Validierungsansatz

- **Probelauf** (Task 4): kompletter Ablauf auf Staging, Prüfliste unten,
  Abnahme durch den Nutzer im Browser.
- **Prüfliste** (Probelauf und Go-live):
  - HTTP 200 aller Seiten aus Haupt-, Meta- und Footer-Navigation (de/en),
    Produkt- und News-Detailseiten, Backend-Login.
  - `ddev site-audit` (`config/site-audit.json`, Referenz = v12 live,
    eingefroren): Status, Weiterleitungen und Head-Daten (Title,
    Description, Canonical, hreflang, Robots, OG) aller URLs aus Sitemaps
    und Links live gegen v14; gewollte Abweichungen als `normalize`-Regel
    mit `why`. Dazu Stichprobe der Redirects.
  - `ddev site-audit shoot`/`visual` (Abschnitt `visual` in
    `config/site-audit.json`): Screenshots von 31 repräsentativen Seiten
    (de/en) in 3 Auflösungen plus Szenarien (Off-Canvas, Hauptmenü-Flyout,
    Suche, Produkt-Akkordeon/Tabs), v12 live gegen v14; Bericht
    `var/site-audit/visual/report.html`.
  - Formulare absenden (Testmail), Newsletter-Anmeldung.
  - Suche, Kontakt-Suche, Produktfilter, PDF-Download (aus der Ablage).
  - `upgrade:list` leer, TYPO3-Log und PDF-Log ohne Fehler.
  - `robots.txt`, `sitemap.xml`, Canonical und hreflang auf
    `https://www.kist-escherich.com/`.
  - HTTP/2, gzip (`content-encoding`) und Cache-Header
    (`cache-control`) für CSS/JS aus `.htaccess-production` wie auf v12.
- **Nach der Umstellung**: Logs, 404-Log, `kist:pdf:status` und Search
  Console in den ersten Tagen (Task 6).

# Tasks

### Task 1: Plan
Bestandsaufnahme, Entscheidungen 1–9 vorerst freigegeben (2026-11-30).

### Task 2: Voraussetzungen
Abhaken, bevor ein Termin feststeht: 2.7, 2.10, 2.11 und 2.9 Task 2 erledigt
und in `kist-escherich` gemergt; `main` gemergt; Lint ohne Befund;
Optimierungen, die vor dem Go-live nötig sind, ausgewählt.

### Task 3: Produktion einrichten (Nutzer und Claude)
- Nutzer: Datenbank `production_v14` anlegen; `shared/.env`
  (`TYPO3_CONTEXT=Production`, `KIST_PDF_*` ohne `KIST_PDF_CAPTURE_AUTH`,
  Mail) und `shared/config/system/additional.php` (DB-Zugang).
- Claude (auf Anweisung): Dump des Probelaufs importieren lassen, erster
  `dep deploy production`. Document Root noch nicht umstellen.
- Prüfung per CLI (`typo3 site:list`, `upgrade:list`) und optional über eine
  temporäre Subdomain mit Document Root `production-v14/current/public`
  (Links zeigen auf www, nur für Stichproben).

### Task 4: Probelauf auf Staging
Ablauf von Task 5, Schritte 2–11, mit `staging-v14` statt `production-v14`
(Sync `production → staging-v14`, Deploy `staging`), Zeiten notieren,
Prüfliste abarbeiten, Abnahme durch den Nutzer. `site-audit` gegen Staging:
Test-Basis `https://staging-v14.kist-escherich.com/` (eigene Konfiguration
oder `--config`), Basic Auth über `SITE_AUDIT_AUTH_TEST` in der lokalen
`.env` (Nutzer).
Für Releases nach dem Go-live: `config/site-audit-release.json` (Referenz
und Test = Staging): vor dem Deploy `ddev site-audit shoot reference
--config config/site-audit-release.json`, nach dem Deploy `visual run`
mit derselben Konfiguration (Basic Auth über `SITE_AUDIT_AUTH_REFERENCE`
und `SITE_AUDIT_AUTH_TEST`).

### Task 5: Go-live-Tag
Jeder Server-Schritt nur auf Anweisung des Nutzers (`CLAUDE.md`).

1. **Ankündigen**: Inhaltsstopp ab Uhrzeit X an die Redaktion.
2. **v12 sperren und sichern** (Nutzer): `typo3conf/LOCK_BACKEND` anlegen;
   Backup von v12-Datenbank und `fileadmin` (bestehende Sicherung).
   Danach (Claude, auf Anweisung) die **site-audit-Referenz einfrieren**:
   `ddev site-audit crawl reference` gegen v12 live (gedrosselt, zuerst
   `--limit 20`), `var/site-audit/reference.json` nach
   `reports/site-audit/reference-<datum>.json` kopieren und committen;
   ebenso die **Screenshot-Referenz**: `ddev site-audit shoot reference`
   (zuerst `--limit 2`), `var/site-audit/visual/reference.json` und
   `reference/` nach `temp/site-audit/visual-reference-<datum>/` kopieren
   (nicht ins Git) — nach Schritt 12 ist v12 nicht mehr erreichbar.
3. **PDFs exportieren** (nur lesend): `cache_ps14_pdf_hash` als TSV und den
   PDF-Ordner mit Datum (`rsync -a`) in ein Verzeichnis außerhalb von
   `releases/`.
4. **Daten holen** (lokal): `ddev snapshot --name go-live-before-pull`,
   `ddev pull prod-v12 -y`.
5. **Migrieren** (lokal): `ddev exec vendor/bin/ps14-migrate --go-live`;
   `upgrade:list` leer; Prüf-URLs 200.
6. **Beispielseiten** (lokal, in2mcp): API-Key erneuern, Seiten aus
   `content-blocks.yaml` anlegen (Entscheidung 5).
7. **Lokale Testdaten leeren und Dump erzeugen**: `tx_kistpdf_document`,
   `sys_registry` (`kist_pdf`); `ddev export-db --file=sql/go-live-<datum>.sql.gz`.
8. **Dump importieren** (Nutzer, Befehle wie für Staging):
   `scp` → `gunzip -c … | mysql … production_v14`.
9. **Dateien**: `bin/sync-files.sh production production-v14` (Dry Run),
   dann `--execute`.
10. **Deploy**: `ddev exec vendor/bin/dep deploy production` (Code von
    `kist-escherich`, `update-system.sh`).
11. **Nacharbeiten auf dem Server**: `kist:pdf:import --dry-run`, dann ohne
    (ggf. `--accept-changed`); `ke_search:indexing`; Scheduler-Tasks prüfen
    (2.10; `crawler:run`/`crawler:sync` legt der Wizard
    `ps14Site_crawlerSchedulerTasksMigration` an — läuft er beim ersten
    `upgrade:run` nicht, weil v12-Tasks noch unkonvertiert waren, mit
    `update-system.sh` nachziehen); Cron für `scheduler:run` jede Minute
    (Nutzer); `cache:warmup`, danach `crawler:report`.
12. **Umstellen** (Nutzer, konsoleH): Document Root von
    `www.kist-escherich.com` auf `production-v14/current/public`.
13. **Prüfen**: Prüfliste gegen `https://www.kist-escherich.com/`;
    `site-audit` mit der eingefrorenen Referenz und Test-Basis
    `https://www.kist-escherich.com/` (`run` und `visual run`). Bei
    schweren Fehlern: Document Root zurück auf `production`,
    `LOCK_BACKEND` in v12 entfernen.
14. **Freigeben**: Redaktion arbeitet in v14. v12 bleibt gesperrt.

### Task 6: Beobachten (erste Woche)
TYPO3-Log, PDF-Log, 404-Log (fehlende Redirects nachtragen),
`kist:pdf:status` (Erzeugungen pro Tag), Search Console, Backups.

### Task 7: Aufräumen (nach dem Rückweg-Fenster, eigene Freigabe)
Entscheidung 9: `ps14_migration` entfernen, Projekt-Wizards und
`config/migration/`, Elements-Tabelle (P9), Provider `prod.yaml`
(v14-Produktion), Sync künftig `production-v14 → staging-v14`, Skill-Learnings
auf `main`. v12 löschen nur auf eigene Anweisung.

# Status

| Task | Stand | Commit |
|---|---|---|
| 1 Plan | Entscheidungen vorerst freigegeben 2026-11-30 | – |
| 2 Voraussetzungen | offen: 2.7 (powermail 14), 2.10, 2.11, 2.9 Task 2 | – |
| 3 Produktion einrichten | offen | – |
| 4 Probelauf Staging | offen, zurückgestellt (Nutzer 2026-11-30). Test-PDF auf Staging bereits korrekt erzeugt (Release 14) | – |
| 5 Go-live-Tag | offen | – |
| 6 Beobachten | offen | – |
| 7 Aufräumen | offen | – |
