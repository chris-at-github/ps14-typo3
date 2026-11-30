# Requirements

### Überblick & Ziel

Schritt 2, Punkt 9 der KIST-Migration
([kist-v14-functionality.md](kist-v14-functionality.md), Entwurf Schritt 2):
„Seite als PDF“ (`ps14_kist_pdf`) auf v14 heben. Ein Link mit `type=8080`
liefert die aktuelle Seite als PDF. Erzeugt wird das PDF von CloudConvert
(Chrome rendert die Seite mit `?pdf=1`). Jede Erzeugung kostet Credits.
Deshalb wird jedes PDF gespeichert und nur neu erzeugt, wenn sich der Inhalt
des `<main>` geändert hat.

Ziele:

1. **Bestehende PDFs übernehmen**, ohne sie neu zu erzeugen. Nach der
   Migration ändert sich das Markup, die Darstellung bleibt weitgehend
   gleich. Ein reiner Hash-Vergleich würde daher alle PDFs neu erzeugen.
2. **Verhalten härten**: keine leeren oder kaputten PDFs, keine doppelten
   Erzeugungen, keine Erzeugungen durch Bots oder URL-Varianten, Zugangsdaten
   nur über `.env`, Speicherort übersteht Deployments und `cache:flush`.
3. **Einzelne PDFs gezielt löschen** (Redaktion im Backend, CLI, MCP).
4. **Nachtlauf**: Tasks 3–7 laufen ohne Rückfragen (siehe „Nachtlauf“).

- Stand: 2026-11-29, Entscheidungen 1–13 freigegeben (Nutzer); Nachtlauf Tasks 3–7 erledigt (Bericht unten).
- Quelle der Zahlen: v12-Code (`~/www/kist-escherich-com`), lokale Datenbank
  nach `ddev pull prod-v12` und `ps14-migrate`, alte lokale v12-Kopie
  (PDF-Bestand Mai 2025, 68 Hashes von `staging-v12`). Die Zahlen der
  Produktion fehlen noch (Task 2, mit dem Nutzer).

### Bestandsaufnahme

**Code v12** (`public/typo3conf/ext/ps14_kist_pdf/`, Paket `ps14/kist-pdf`):

| Teil | Inhalt |
|---|---|
| `Middleware/PdfRequest` | Frontend-Middleware vor `typo3/cms-adminpanel/renderer`. Rendert die Seite (`$handler->handle()`), reagiert nur auf `type=8080`. Ist `pages.tx_site_disable_sticky_pdf` gesetzt → 307 auf die Seite. Liefert das PDF als `attachment` mit `Link: <…>; rel="canonical"` und `no-store` |
| `Service/RequestService` | Ablauf: Cache vorhanden → Datei, sonst konvertieren und speichern. Dateiname `kist-escherich-<letztes Pfadsegment>.pdf` |
| `Service/CacheService` | Schlüssel `md5('pdf-' . scheme . host . path)`. Hash `md5()` des `<main>`-Inhalts (Whitespace normalisiert). Hash im Caching-Framework `ps14_pdf_hash` (DB-Backend, Lebensdauer 2 Jahre, Wert serialisiert `s:32:"<md5>"`), Datei unter `<var>/cache/data/pdf/<schlüssel>.pdf` |
| `Cache/Frontend/VariableFrontend` | `flush()` leer, damit `cache:flush` die Hashes nicht löscht |
| `Service/ConvertService` | CloudConvert-Job `capture-website` (Chrome, Hochformat, Hintergrund, Ränder 10, `wait_until=load`, 250 ms) + `export/url`. URL: `cloudconvertBaseDomain` (sonst Host der Anfrage) + Pfad + `?pdf=1` |
| `Vendor/` | per Composer im Extension-Ordner: `cloudconvert/cloudconvert-php` 3.4.2, `symfony/http-client` 7.1, `nyholm/psr7`, php-http |
| Konfiguration | Extension-Konfiguration `cloudconvertApiKey`, `cloudconvertBaseDomain` (Klartext in `settings.php`, für Staging mit Basic-Auth in der URL), TypoScript `pdfGenerate < page` mit `typeNum = 8080` |
| Unbenutzt | `PdfController` (Demo-JSON), Plugin `Pdf`, Icons |
| `ps14_site` (v12) | `Middleware/LinkHeader` (setzt bei `type=8080` erneut den Canonical-Link), `block.linkToPdf`, Partials `Downloads/PageToPdf.html` und `Page/Layout/Sticky.html` (PDF-Link mit `rel="nofollow"`), `pdf.scss`, `site-pdf.js`, Bedingung `?pdf=1` (eigenes CSS/JS, kein Lazyload), `pdf` in `FE.cacheHash.excludedParameters` |

**Bereits in v14** (Schritt 1):

| Teil | Stand |
|---|---|
| `block.linkToPdf` | vorhanden (`page:uid`, `addQueryString = untrusted`, `type=8080`) |
| `Partials/Downloads/PageToPdf.html` | vorhanden, im Element „Dateilinks“ über `tx_site_wkhtmltopdf_enabled`/`_title` |
| `pages.tx_site_disable_sticky_pdf` | vorhanden (Label „Sticky-Leiste“) |
| `pdf.scss`, `site-pdf.js` | vorhanden, noch nicht eingebunden |
| `Extensions/Step2/Pdf.setup.typoscript` | geparkt (alte Pfade `/assets/...`, `moduleProcessor`-Einstellungen) |
| Sticky-Leiste | entfällt (D5) — damit auch der PDF-Link auf jeder Seite |
| `pdf` in `excludedParameters` | fehlt (B10: „kommt mit E5“) |
| Deployment | `var/` ist **nicht** geteilt (nur `var/lock`, `var/log`, `var/session`). Dateien unter `var/cache/` gingen bei jedem Deploy verloren |
| Datenbank-Dump | `prod-db-dump.php` exportiert `cache_*` ohne Daten: die Hashes gibt es nur auf der Produktion |

**Daten:**

| Was | Anzahl / Wert |
|---|---|
| Element „Dateilinks“ mit PDF-Link | 26 (13 de + 13 en) |
| Seiten mit `tx_site_disable_sticky_pdf = 1` | 129 |
| Seiten mit `SYS_LASTCHANGED` | 398 von 534 (v14 lokal), 383 von 488 (alte v12-Kopie) |
| Alte lokale v12-Kopie (Mai 2025) | 387 PDFs, 231 MB, 44 kleiner als 100 KB, keine leere Datei; 68 Hashes in `cache_ps14_pdf_hash` |
| Zuordnung der Dateien zu URLs | 285 von 387 über die URLs der v14-Sitemaps (de/en) mit Host `www.kist-escherich.com` (270) bzw. `staging-v12.kist-escherich.com` (15) |
| Zuordnung der Hashes | 44 von 68, alle mit Host `staging-v12.kist-escherich.com` |
| Reproduzierbarkeit des v12-Hashes | Der Hash der live-Seite ist stabil (44 von 44 bei zwei Abrufen gleich). Die Staging-Hashes passen weder zu live noch zur alten lokalen v12-Instanz (0 von 44) — andere Umgebung bzw. anderer Stand. Ob die Hashes der Produktion zu live passen, zeigt erst Task 2 |
| Produktion | offen: Zahl der Hashes, Zahl, Größe und Pfad der PDFs (Task 2) |

**Schwachstellen in v12** (Grundlage für das Härten):

- `convert()` liefert bei einem leeren Export `null`. `set()` speichert
  trotzdem eine leere Datei samt Hash, danach wird sie ausgeliefert.
- Eine Ausnahme von CloudConvert führt zu HTTP 500. Ein vorhandenes älteres
  PDF wird nicht als Ersatz geliefert.
- Die Prüfung „kleiner als 100 KB“ schreibt nur ins Log und liefert die
  Datei trotzdem aus.
- Keine Sperre: Mehrere gleichzeitige Anfragen erzeugen dasselbe PDF
  mehrfach.
- Der Hash hängt am rohen Markup: Zufalls-IDs, `cHash`, verarbeitete
  Bildnamen und jede Markup-Änderung lösen eine Neuerzeugung aus.
- Der Schlüssel enthält den Host: Staging und Produktion haben getrennte
  Bestände, ein Domainwechsel verliert alle.
- `type=8080` mit beliebigen weiteren Parametern (`addQueryString =
  untrusted`, z. B. Filter) ändert das `<main>`, also den Hash, und
  überschreibt das PDF der Seite.
- Kein Schutz vor Bots: Jeder Abruf von `?type=8080` kann eine Erzeugung
  auslösen; das PDF hat kein `X-Robots-Tag`.
- Die Hashes liegen in einem Cache. Den Schutz vor `cache:flush` stellt nur
  das überschriebene `flush()` her; Garbage Collection oder ein Dump ohne
  Cache-Daten löschen sie trotzdem.
- Die Datei wird direkt geschrieben, nicht über eine temporäre Datei mit
  Umbenennen.
- Einzelne PDFs lassen sich nur über das Dateisystem löschen.
- Zugangsdaten im Klartext in `settings.php`.

### Scope

**In scope:**

- Neue Projekt-Extension `packages/kist_pdf` (Muster `kist_product`):
  Middleware, Seitentyp 8080, Site Set `kist/pdf`, Dienste, CLI-Befehle,
  eigene Tabelle für die PDFs.
- Übernahme der PDFs und Hashes der Produktion (Import mit
  Aktualitätsprüfung).
- Härten (Entscheidungen 4–9) und gezieltes Löschen (Entscheidung 3).
- Einbindung `pdf.scss`/`site-pdf.js` per Vite, `pdf` in den
  `excludedParameters`, Zugangsdaten über `.env`.
- Ein Test-PDF auf Staging zum Sichtvergleich mit v12 (mit dem Nutzer,
  kostet Credits).

**Out of scope:**

- Ein anderer Dienst oder ein lokales Rendering (Optimierung P7:
  Print-CSS + Browser-Druck); bleibt in der Optimierungsliste.
- Die Sticky-Leiste (entfällt, D5).
- Neuerzeugung aller PDFs.

### Key Decisions (freigegeben 2026-11-29)

1. **Extension**: `packages/kist_pdf` (Key `kist_pdf`, Namespace
   `Kist\Pdf`, Paket `kist/pdf`, Site Set `kist/pdf`), wie `kist_product`
   im Hauptrepo. `PdfController`, Plugin und Demo-Code entfallen;
   `LinkHeader` aus `ps14_site` wird Teil der Middleware.
2. **CloudConvert per Composer**: `cloudconvert/cloudconvert-php` (aktuelle
   3.x, PHP-8.4-Kompatibilität auf Packagist prüfen) in der Root-
   `composer.json`; HTTP über den PSR-18-Client von TYPO3 (Guzzle), kein
   `Vendor/` im Extension-Ordner. `ddev composer require` ist für den
   Nachtlauf freigegeben (Entscheidung 13). Passt das SDK nicht zu PHP 8.4
   bzw. PSR-18, ruft ein kleiner eigener Client die REST-API
   (`/v2/jobs`, `/v2/jobs/{id}`) direkt über den `RequestFactory` von TYPO3
   auf — die Jobs bleiben gleich.
3. **Speicher und gezieltes Löschen**:
   - Tabelle `tx_kistpdf_document`: Seite (`pid` = Seite des PDFs),
     Sprache (`language`, eigene Spalte, nicht übersetzbar), Pfad,
     Schlüssel, Fingerprint, Datei, Größe, erzeugt am, zuletzt ausgeliefert,
     Zahl der Erzeugungen, Status (`current`, `stale`, `failed`), Quelle
     (`imported`, `generated`), Fehlermeldung.
   - Der Datensatz liegt auf der Seite des PDFs: Im Modul „Liste“ sieht die
     Redaktion das PDF bei der Seite und kann es dort löschen. TCA nur
     lesend (Felder `readOnly`), Erstellen nur durch die Extension, Löschen
     erlaubt (auch per MCP `delete_record`).
   - Gelöschte Datensätze gelten sofort als nicht vorhanden: Der nächste
     Abruf erzeugt das PDF neu. Die Datei entfernt `kist:pdf:cleanup`
     (Scheduler-Task täglich), kein DataHandler-Hook.
   - CLI: `kist:pdf:delete --page=<uid> [--language=<id>] [--path=…]` und
     `kist:pdf:invalidate` (siehe 11).
   - Dateien in `var/kist-pdf/<uid>.pdf`, Ordner in `shared_dirs`
     (`deploy/typo3.php`), nicht öffentlich; Auslieferung nur über die
     Middleware. Deployer legt den Ordner in `shared/` an; `.env` und
     andere Dateien dort bleiben unberührt.
4. **Fingerprint statt Rohmarkup**: Der Hash wird über den *Inhalt* des
   `<main>` gebildet, nicht über das Markup:
   - sichtbarer Text in Dokumentreihenfolge (Whitespace normalisiert),
   - Bilder als Original-Datei (Dateiname ohne `_processed_`-Pfad und
     `csm_`-Hash) und Alt-Text,
   - Link-Ziele ohne `cHash`,
   - Tabellenstruktur (Zeilen/Zellen), Überschriften-Ebenen,
   - ohne Klassen, IDs, Inline-Skripte, SVGs, Formular-Tokens.
   Folge: Markup-Umbauten (z. B. O1, BEM) erzeugen kein neues PDF.
   Layoutänderungen, die nur das CSS betreffen, haben auch in v12 keine
   Neuerzeugung ausgelöst. Für bewusste Layoutänderungen gibt es eine
   Version im Fingerprint (Setting `kistPdf.fingerprintVersion`) und den
   Befehl `kist:pdf:invalidate`.
5. **Schlüssel ohne Host**: Seite + Sprache + Pfad (z. B. für
   Produkt-Detailseiten). Die alten Schlüssel (mit Host) werden nur beim
   Import ausgewertet.
6. **Nur erlaubte Anfragen erzeugen**:
   - abrufbar auf allen Seiten ohne `tx_site_disable_sticky_pdf` (wie v12),
   - neu erzeugt nur auf Seiten mit PDF-Link (Element „Dateilinks“ mit
     `tx_site_wkhtmltopdf_enabled`) oder mit vorhandenem PDF; sonst liefert
     ein vorhandenes PDF, ohne eines HTTP 404,
   - `type=8080` nur ohne weitere Parameter (außer Produkt-Detail-Argumenten
     mit gültigem `cHash`); sonst 307 auf die Seite,
   - keine Erzeugung mit Backend-Login, Vorschau oder Workspace (sonst
     landen versteckte Inhalte im PDF); ein vorhandenes PDF wird geliefert,
   - `X-Robots-Tag: noindex, nofollow` am PDF, `rel="nofollow"` am Link,
     `Disallow: /*type=8080` in der `robots.txt`.
7. **Budget**: höchstens 20 Erzeugungen pro Stunde und 100 pro Tag
   (Settings). Darüber wird ein vorhandenes PDF geliefert, sonst HTTP 503
   mit `Retry-After`; Eintrag ins Log. Gezählt wird über die Tabelle.
8. **Robuste Erzeugung**:
   - Sperre je Schlüssel (`LockFactory`, nicht blockierend); eine zweite
     Anfrage bekommt das vorhandene PDF bzw. 503 mit `Retry-After`,
   - Prüfung des Ergebnisses: beginnt mit `%PDF-`, mindestens 10 KB, endet
     mit `%%EOF`; sonst nicht speichern, Status `failed` mit Meldung,
   - Schreiben über eine temporäre Datei und `rename()`,
   - Fehler bei CloudConvert: vorhandenes (veraltetes) PDF ausliefern,
     sonst 503; nie 500,
   - Zeitlimit für den Job (Setting, Vorschlag 60 s), Logging mit Seite,
     Dauer, Größe; nach einem `failed` frühestens nach 1 Stunde erneut
     versuchen.
9. **Zugangsdaten und Umgebungen**: API-Key und Basis-URL (Staging mit
   Basic-Auth) aus `.env` über `config/system/additional.php`
   (`KIST_PDF_CLOUDCONVERT_API_KEY`, `KIST_PDF_CAPTURE_BASE_URL`,
   `KIST_PDF_CONVERTER`; Basic-Auth als Header über `KIST_PDF_CAPTURE_AUTH`,
   siehe Abweichung 12). Ohne Key oder in DDEV ein **Dummy-Konverter**,
   der ein Beispiel-PDF mit Seitentitel liefert: lokal kostet kein Test
   Credits. Echte Erzeugung nur mit `KIST_PDF_CONVERTER=cloudconvert`.
   `.env.dist` erhält die Namen ohne Werte; Staging- und Produktions-`.env`
   pflegt der Nutzer.
10. **Übernahme der PDFs**, Befehl `kist:pdf:import`:
    1. Export von der Produktion (nur lesend, mit dem Nutzer): die Zeilen
       von `cache_ps14_pdf_hash` (Schlüssel → v12-Hash) als TSV und der
       Ordner `…/cache/data/pdf/` mit Datei-Datum (`rsync -a` bzw. `tar`).
    2. Zuordnung: Für alle Seiten (de/en, aus der Datenbank über den
       Router von TYPO3, nicht nur aus der Sitemap) und alle
       Produkt-Detail-URLs den alten Schlüssel
       `md5('pdf-https' + Host + Pfad)` berechnen (Hosts konfigurierbar,
       Standard `www.kist-escherich.com`) und mit den Dateien abgleichen.
    3. **Aktualität per Datum** (offline, Hauptprüfung): Das PDF ist
       aktuell, wenn die letzte Änderung der Seite nicht neuer ist als die
       Datei — größter Wert aus `pages.SYS_LASTCHANGED`, `pages.tstamp`,
       `tt_content.tstamp` der Seite (inkl. verschachtelter Elemente) und
       bei Produkt-Detailseiten `tstamp` des Produkts und seiner
       Kind-Datensätze. Gelesen aus der übernommenen v12-Datenbank, also
       **vor** jeder Änderung in v14.
    4. **Aktualität per Hash** (zusätzlich, nur wenn Task 2 zeigt, dass die
       Hashes der Produktion zu live passen): live-Seite **ohne**
       `type=8080` abrufen (sonst könnte v12 eine Erzeugung starten),
       v12-Hash berechnen, mit dem gespeicherten vergleichen.
    5. Aktuelle PDFs übernehmen: Datei nach `var/kist-pdf/`, Datensatz mit
       dem **Fingerprint der v14-Seite** (Status `current`, Quelle
       `imported`). Veraltete: übernehmen mit Status `stale` (beim nächsten
       Abruf neu erzeugt, bis dahin ausgeliefert).
    6. Bericht: übernommen, veraltet, nicht zugeordnet (Dateien bleiben im
       Export), als Tabelle auf der Konsole und als CSV in `var/log/`.
    `--dry-run` schreibt nichts. Ablauf beim Go-live: Export kurz vor der
    Umstellung, Import auf v14 nach `ps14-migrate`. Änderungen zwischen
    Export und Import erkennt Schritt 3 von selbst; ein Inhaltsstopp ist
    nicht nötig.
11. **Befehle**: `kist:pdf:import`, `kist:pdf:status` (Bestand, Status,
    Erzeugungen im Monat), `kist:pdf:delete`, `kist:pdf:invalidate
    --page=… | --all` (Status `stale`, ohne Erzeugung), `kist:pdf:cleanup`
    (Dateien ohne Datensatz, Datensätze gelöschter Seiten, temporäre
    Dateien). Kein Befehl erzeugt PDFs in Massen.
12. **Darstellung**: `pdf.scss`/`site-pdf.js` per `vite:asset` in der
    Bedingung `?pdf=1`. Im Nachtlauf: Markup-Vergleich der `?pdf=1`-Seite
    v12/v14 (curl, nur lesend). Mit dem Nutzer: Test-PDF auf Staging
    (1–3 Erzeugungen), Sichtvergleich mit dem v12-PDF derselben Seite.
13. **Nachtlauf** (Tasks 3–7 ohne Rückfragen, Regeln aus
    [[overnight-run-rules]]):
    - erlaubt: `ddev composer require cloudconvert/cloudconvert-php` (nur
      dieses Paket), `extension:setup`, Wizards, Linter, Commits auf
      `feature/pdf`, Scheduler-Task lokal anlegen, read-only curl gegen
      www.kist-escherich.com (nie `type=8080`), kleine Entscheidungen im
      Plan dokumentieren,
    - nicht erlaubt: echte CloudConvert-Aufrufe, Zugriff auf Staging oder
      Produktion, `ddev pull`, Deploy, Push, Merge, destruktive
      DB-Operationen außerhalb der neuen Tabelle,
    - Testdaten: alte lokale v12-Kopie (387 PDFs, 68 Hashes, Datei-Datum)
      und die lokale Datenbank, kopiert nach `temp/kist-pdf-export/` im
      Format des Produktions-Exports,
    - am Ende: Bericht im Plan (erledigt, Abweichungen, offene Fragen).

### Risks (mit Gegenmaßnahme)

| Risiko | Gegenmaßnahme |
|---|---|
| Zuordnung unvollständig (Seiten außerhalb der Sitemap, alte Slugs) | Kandidaten aus der Datenbank statt aus der Sitemap (alle Seiten de/en, alle Produkte); Hosts konfigurierbar; nicht zugeordnete Dateien bleiben im Export und stehen im Bericht |
| v12-Hash der Produktion nicht reproduzierbar | Hauptprüfung per Datum (offline); Hash nur zusätzlich, wenn Task 2 ihn bestätigt |
| Inhaltsänderungen zwischen Export und Import | Datumsprüfung gegen die v12-Daten des Dumps beim Import; v14-Änderungen danach ändern den Fingerprint |
| Datum unzuverlässig (`SYS_LASTCHANGED` fehlt bei 136 Seiten) | Maximum mehrerer Felder (Seite, Inhalte, Produkt); ohne jedes Datum → `stale` |
| Änderungen außerhalb der Seite (z. B. referenzierte Inhalte, Menüs) | Datumsprüfung erfasst sie nicht; der v14-Fingerprint erfasst sie ab dem Import; dokumentierte Grenze |
| Fingerprint zu grob | Dokumentreihenfolge ist Teil des Fingerprints; Unit-Tests mit Beispielseiten (gleiche Darstellung v12/v14 → gleich, Textänderung → anders) |
| CloudConvert-API bzw. SDK passt nicht zu PHP 8.4 | Fallback: eigener schlanker REST-Client (Entscheidung 2); Test-Erzeugung auf Staging mit dem Nutzer |
| Kosten durch Tests oder Bots | Dummy-Konverter lokal, Budget, Erzeugung nur auf erlaubten Seiten, keine Parameter, `noindex`, `robots.txt` |
| Doppelte Erzeugung bei parallelen Abrufen | Sperre je Schlüssel |
| Kaputte oder leere PDFs | Prüfung vor dem Speichern, atomisches Schreiben, `failed` mit Wartezeit |
| Verlust bei Deploy oder `cache:flush` | eigener Ordner in `shared_dirs`, Tabelle statt Cache |
| Versteckte Inhalte im PDF | keine Erzeugung mit Backend-Login, Vorschau oder Workspace |

### Validierungsansatz

- Unit-Tests: Fingerprint, Prüfung des PDF-Inhalts, Schlüssel- und
  Zuordnungslogik, Datumsprüfung.
- Dummy-Konverter (lokal): Erzeugen, Ausliefern, Sperre (zwei parallele
  Anfragen → eine Erzeugung), Fehlerfall (kaputtes PDF wird nicht
  gespeichert, altes wird geliefert), Budget, Parameter- und Bot-Regeln,
  Backend-Login, `tx_site_disable_sticky_pdf`, Header.
- Löschen: Datensatz per Liste bzw. MCP löschen → nächster Abruf erzeugt
  neu; `kist:pdf:cleanup` entfernt die Datei.
- Import mit der alten lokalen Kopie: Zahlen im Bericht (zugeordnet,
  aktuell, veraltet), `--dry-run` ohne Änderung, zweiter Lauf ändert
  nichts.
- `cache:flush`: PDFs und Datensätze bleiben.
- Mit dem Nutzer: Export der Produktion, Probelauf, Test-PDF auf Staging,
  Deploy auf Staging (Ordner in `shared/`).

# Tasks

### Task 1: Plan
Bestandsaufnahme, Entscheidungen 1–13 freigegeben (2026-11-29).

### Task 2: Bestand der Produktion (mit dem Nutzer)
Nur lesend: Pfad und Zahl der PDFs, Zahl der Hashes, Export für den
Probelauf (ohne Zugangsdaten); Hash-Reproduzierbarkeit gegen live prüfen
(Entscheidung 10.4).

### Task 3: Extension und Speicher (Nachtlauf)
`kist_pdf` mit Tabelle (TCA nur lesend, Löschen erlaubt), Site Set,
Seitentyp 8080, Middleware, Konvertern (CloudConvert, Dummy),
Zugangsdaten über `.env`/`additional.php`, `shared_dirs`, Readme.

### Task 4: Fingerprint und Härten (Nachtlauf)
Fingerprint mit Tests, Sperre, Prüfung, atomisches Schreiben, Budget,
Parameter- und Bot-Regeln, Backend-Login, Header, `robots.txt`.

### Task 5: Befehle und Import (Nachtlauf)
`kist:pdf:import` (Zuordnung, Datum, optional Hash, `--dry-run`, Bericht),
`status`, `delete`, `invalidate`, `cleanup` + Scheduler-Task; Probelauf mit
der alten lokalen Kopie in `temp/kist-pdf-export/`; Ablauf für den Go-live
im Migrationsplan.

### Task 6: Darstellung (Nachtlauf, Sichtprüfung mit dem Nutzer)
Vite-Einbindung `?pdf=1`, `excludedParameters`, Step2-Datei entfernen,
Markup-Vergleich `?pdf=1` mit live. Mit dem Nutzer: Test-PDF auf Staging,
Sichtvergleich.

### Task 7: Bereinigung und Doku (Nachtlauf, Merge mit dem Nutzer)
Readme, Optimierungsliste, Skill-Learnings (Vorschlag, auf `main` erst
nach Freigabe), Bericht im Plan; Merge nach Freigabe.

# Status

| Task | Stand | Commit |
|---|---|---|
| 1 Plan | freigegeben 2026-11-29 | 2cba8c8 |
| 2 Bestand Produktion | offen (mit dem Nutzer) | – |
| 3 Extension und Speicher | erledigt 2026-11-29 (Nachtlauf): `packages/kist_pdf`, Tabelle `tx_kistpdf_document` (TCA nur lesend, Löschen erlaubt, Datensatz auf der Seite), Middleware, Konverter CloudConvert (SDK 3.4.4, Guzzle mit Zeitlimit) und Dummy, Zugangsdaten per `getenv()`, eigenes Log ab INFO | 5ead457 |
| 4 Fingerprint und Härten | erledigt 2026-11-29 (Nachtlauf): Fingerprint, Sperre, Prüfung, atomisches Schreiben, Budget, Parameter- und Bot-Regeln, Header, `robots.txt`, `rel="nofollow"` | 5ead457, d680855 |
| 5 Befehle und Import | erledigt 2026-11-29 (Nachtlauf): `import`, `status`, `delete`, `invalidate`, `cleanup`, `fingerprint`; Probelauf mit der alten lokalen Kopie | 0a85802 |
| 6 Darstellung | erledigt bis auf Sichtprüfung (Nachtlauf): `?pdf=1` mit `pdf.scss`/`site-pdf.js`, Step2-Datei entfernt, `shared_dirs`, `.env.dist`. Offen mit dem Nutzer: Test-PDF auf Staging | d680855 |
| 7 Bereinigung und Doku | erledigt (Nachtlauf): Readme, Plan, Deployment-Doku, Optimierungsliste, Vorschlag Skill-Learnings; Squash-Merge in `kist-escherich` 2026-11-30, Branch gelöscht | 4af510c |
| Staging | deployt 2026-11-30 (Release 14) mit Basic-Auth als Header (Abweichung 12). Vorher nötig: `bootstrap/.gitkeep` für den Iconfont-Build im sauberen Checkout (cc3f374); Upgrade-Wizards überspringen sich, wenn die v12-Spalten fehlen (`foreign_uid`, `list_type`) — die Staging-DB hat die v14-Struktur ohne Altspalten. Offen: Test-PDF und Sichtvergleich (Nutzer) | cc3f374 ff. |

# Abweichungen vom Plan (Nachtlauf)

1. **Kein eigener Seitentyp**: Statt `pdfGenerate < page` (TypoScript-Kopie,
   hängt von der Ladereihenfolge ab) ersetzt die Middleware `type=8080` vor
   `prepare-tsfe-rendering` durch den Seitentyp 0. Gerendert wird die
   normale Seite inkl. Seitencache; Import (Abruf der normalen Seite) und
   Auslieferung bilden denselben Fingerprint (geprüft: 4 von 4 gleich, auch
   nach `cache:flush`).
2. **Weitere Parameter**: 307 auf die saubere PDF-URL (`?type=8080`) statt
   auf die Seite. Unbekannte Parameter ohne cHash lehnt TYPO3 schon vorher
   mit 404 ab (`enforceValidation`).
3. **Sticky-Leiste vorhanden**: Laut Inventar D5 entfällt sie, sie ist in
   v14 aber eingebaut und setzt auf jeder Seite ohne
   `tx_site_disable_sticky_pdf` einen PDF-Link (`rel="nofollow"`). Damit
   dürfen wie in v12 alle diese Seiten PDFs erzeugen; Schutz über Budget,
   `nofollow`, `robots.txt`, `noindex`. Entscheidung 2026-11-30: Die
   Sticky-Leiste bleibt in KIST mit allen Einstellungen, in der Vorlage gibt
   es sie nicht (Inventar D5).
4. **Keine Unit-Tests**: Das Projekt hat kein PHPUnit/testing-framework
   (Installation nicht freigegeben). Geprüft wurde über die Befehle
   (`kist:pdf:fingerprint`, `import --dry-run`) und curl-Szenarien mit dem
   Dummy-Konverter (siehe Bericht) → Optimierung P23.
5. **Zugangsdaten** per `getenv()` in `PdfConfiguration` statt über
   `additional.php`: auf den Servern ist nur `shared/.env` zu ergänzen.
6. **Budget-Zähler** in `sys_registry` (Stunde, Tag, Monat) statt über die
   Tabelle: zählt auch fehlgeschlagene Versuche, die Credits kosten können.
7. **Sperre nicht blockierend**: Eine zweite Anfrage wartet nicht, sondern
   bekommt das vorhandene PDF bzw. 503 mit `Retry-After: 30`.
8. **Modul-CSS** (z. B. `teaser.scss`) lädt bei `?pdf=1` weiterhin, weil es
   in v14 in den Templates eingebunden ist (v12: `cssModuleEnabled = 0`) →
   Sichtprüfung, ggf. Optimierung P24.
9. **Scheduler fehlt** (Schritt 2.10): `kist:pdf:cleanup` läuft erst mit dem
   Scheduler täglich; bis dahin per Cron oder von Hand → P25.
10. **Rechte** (2026-11-30): Wizard `kistPdf_backendGroupPermissionMigration`
    ergänzt `tx_kistpdf_document` in `tables_select`/`tables_modify` aller
    Gruppen, die `tt_content` oder Produkte bearbeiten (lokal: [4]
    „Permission - Content“, [5] „Permission - Product“); läuft beim Go-live
    mit `ps14-migrate`.
11. **IST-Zustand übernehmen** (2026-11-30): `kist:pdf:import
    --accept-changed` übernimmt jedes zugeordnete PDF als aktuell, auch wenn
    sich die Seite seit dem PDF geändert hat (Probelauf: 282 statt 0
    aktuell). Abgeschnittene PDFs und Seiten, die es in v14 nicht gibt,
    bleiben ausgenommen.
12. **Basic-Auth als Header** (2026-11-30): statt Zugangsdaten in
    `KIST_PDF_CAPTURE_BASE_URL` eigene Variable `KIST_PDF_CAPTURE_AUTH`
    (`user:passwort`, nur Staging). Sie geht als Header `Authorization` an
    CloudConvert (Option `headers` von `capture-website`, laut Operations-API
    für Chrome vorhanden; gilt auch für CSS/JS/Bilder) und an den Import bzw.
    `kist:pdf:fingerprint`, aber nur für Seiten der Capture-Basis — nie an
    den v12-Hash-Check. Die URL bleibt frei von Zugangsdaten (Logs,
    Meldungen).

# Ablauf beim Go-live

1. **Vor der Umstellung (v12 live)**, nur lesend auf der Produktion:
   - `cache_ps14_pdf_hash` als TSV exportieren (`identifier`, `content`)
     → `hashes.tsv`,
   - den PDF-Ordner von v12 mit Datei-Datum kopieren (`rsync -a`) → `pdf/`,
   - beides in ein Verzeichnis, das die v14-Produktion lesen kann (Pfad
     klärt Task 2; nicht in `releases/`).
2. **Nach `ps14-migrate` und Deploy von v14** (vor der DNS-Umstellung):
   - `vendor/bin/typo3 kist:pdf:import --source=<export> --base-url=<v14-URL> --dry-run`,
     Bericht prüfen (`var/log/kist-pdf-import-*.csv`),
   - optional `--check-hash=https://www.kist-escherich.com`, solange v12
     live ist (nur wenn Task 2 die Hashes bestätigt),
   - ohne `--dry-run` wiederholen (mit `--accept-changed`, wenn der Stand
     von v12 als IST-Zustand gelten soll), `kist:pdf:status`.
3. `.env` der Produktion: `KIST_PDF_CONVERTER=cloudconvert`,
   `KIST_PDF_CLOUDCONVERT_API_KEY` (Nutzer), `KIST_PDF_CAPTURE_BASE_URL`
   nur, wenn CloudConvert eine andere URL abrufen soll.
4. Nach der Umstellung: Log `typo3_kist_pdf_*.log` und `kist:pdf:status`
   (Erzeugungen pro Tag) beobachten.

# Bericht Nachtlauf (2026-11-29)

Alle Prüfungen lokal mit dem Dummy-Konverter, **keine** CloudConvert-Aufrufe,
kein Zugriff auf Staging oder Produktion, kein `type=8080` gegen v12.

**Auslieferung und Härten** (curl gegen DDEV):

| Szenario | Ergebnis |
|---|---|
| Erster Abruf einer Produktseite | PDF erzeugt (Dummy), Datensatz `current`, Header `attachment`, Canonical, `X-Robots-Tag` |
| Zweiter Abruf, auch nach `cache:flush` | aus der Ablage (40 ms), keine Erzeugung |
| Englische Seite | eigener Datensatz (Sprache 1) |
| Seite mit `tx_site_disable_sticky_pdf` | 307 auf die Seite |
| Unbekannter Parameter | 404 von TYPO3 (cHash) |
| Zwei parallele Abrufe (`KIST_PDF_DUMMY_MODE=slow`) | eine Erzeugung, zweite Anfrage 503 mit `Retry-After: 30` |
| Kaputtes Ergebnis (`fail`) mit altem PDF | nicht gespeichert, Status `failed`, altes PDF geliefert, kein zweiter Versuch in der Wartezeit |
| Kaputtes Ergebnis ohne PDF | 503 mit `Retry-After: 3600` |
| Datensatz per MCP gelöscht (wie Modul „Liste“) | nächster Abruf erzeugt neu; `kist:pdf:cleanup` entfernt die alte Datei |
| Log | Erzeugungen (INFO) und Fehler in `var/log/typo3_kist_pdf_*.log` |

**Fingerprint v12 ↔ v14** (`kist:pdf:fingerprint`, live gegen DDEV, 30
zufällige Seiten de/en aus den Sitemaps): 23 gleich trotz neuem Markup. Die
7 Unterschiede sind echte sichtbare Abweichungen von v14: deutsche
Kategorie-Badges auf englischen Seiten (P13, 3×), fehlendes Formular auf
„Service & Support“ (Schritt 2.7), Teaser in anderer Reihenfolge bzw. ein
zusätzlicher Teaser (3×).

**Import mit der alten lokalen Kopie** (`temp/kist-pdf-export/`, 387 PDFs
von Mai 2025, 68 Hashes von `staging-v12`):

| Ergebnis | Dateien |
|---|---|
| übernommen (alle `stale`: Seiten seit 2026 geändert, Kopie von 2025) | 283 |
| übersprungen, abgeschnitten (ohne `%%EOF`, Größe Vielfaches von 4 KB — v12 hat sie so ausgeliefert) | 8 (+2 nicht zugeordnet) |
| Doppelt (zweiter Host) | 7 |
| nicht zugeordnet (gelöschte/umbenannte Seiten, alte Slugs) | 89 |

Gegenproben: zweiter Lauf ändert nichts (283 „exists“); Dateien mit neuem
Datum werden `current` und ohne Erzeugung als Original (1,1 MB) geliefert;
veraltete werden beim Abruf neu erzeugt. Hash-Prüfung: Die Staging-Hashes
passen weder zu live noch zur alten lokalen Instanz (0 von 44) — ob die
Hashes der Produktion passen, zeigt Task 2.

**Lokaler Zustand**: Tabelle mit 284 Test-Datensätzen und 185 MB in
`var/kist-pdf/` (aus dem Probelauf). Zum Leeren: Datensätze löschen
(`kist:pdf:delete --page=…` bzw. Tabelle leeren) und `kist:pdf:cleanup`.

**Offen mit dem Nutzer**: Task 2 (Export der Produktion), Test-PDF auf
Staging und Sichtvergleich (Entscheidung 12). Erledigt 2026-11-30:
Sticky-Leiste bleibt (Abweichung 3), Rechte (Abweichung 10), IST-Zustand
(Abweichung 11), Basic-Auth als Header (Abweichung 12), Merge in
`kist-escherich` (4af510c), Deploy auf Staging (Release 14).

**Deployment**: `deploy/typo3.php` ist versioniert und wird beim Deploy aus
DDEV verwendet; `shared/var/kist-pdf` legt `deploy:shared` beim nächsten
Deploy selbst an. Auf dem Server sind nur die `KIST_PDF_*`-Variablen in
`shared/.env` zu ergänzen (Nutzer).

**Vorschlag Skill-Learnings** (auf `main` erst nach Freigabe):

- `migrating-typo3-projects`, Pitfalls: Router übernimmt Routen-Argumente
  (Extbase-Enhancer) in `getQueryParams()` — für „nur diese Parameter“ die
  Query der URL prüfen; `pdfGenerate < page`-Kopien hängen von der
  TypoScript-Ladereihenfolge der Sets ab (Seitentyp lieber per Middleware
  tauschen); `ddev typo3 …` in `while read`-Schleifen mit `< /dev/null`
  aufrufen (liest sonst stdin).
- `migrating-typo3-projects`, Verify: Daten, die nur in `cache_*`-Tabellen
  liegen, fehlen im Dump (`prod-db-dump.php`) — vor dem Go-live gesondert
  exportieren; Dateien unter `var/` sind beim Deployer-Deploy nicht geteilt.
