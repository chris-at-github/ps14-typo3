# KIST PDF

Liefert die aktuelle Seite als PDF (`?type=8080`), erzeugt von CloudConvert.
Jede Erzeugung kostet Credits: Jedes PDF wird gespeichert und nur neu
erzeugt, wenn sich der Inhalt der Seite geändert hat.

## Funktionen

| Teil | Beschreibung |
|---|---|
| Middleware `kist/pdf/delivery` | reagiert auf `type=8080`, rendert die normale Seite (Typ 0, Seitencache) und liefert das gespeicherte PDF oder erzeugt es neu |
| Fingerprint | SHA-256 über den Inhalt des `<main>`: Text, Bilder (Originaldatei, Alt-Text), Link-Ziele, Überschriften, Tabellen; ohne Klassen, IDs, Skripte, SVGs. Neues Markup mit gleichem Inhalt erzeugt kein neues PDF |
| Tabelle `tx_kistpdf_document` | ein Datensatz je Seite, Sprache und Pfad, gespeichert auf der Seite selbst; im Modul „Liste“ nur lesend, Löschen erlaubt |
| Dateien | `var/kist-pdf/<kennung>.pdf`, nicht öffentlich, in `shared_dirs` |
| Konverter | `CloudConvertConverter` (Job wie v12: Chrome, Hochformat, Hintergrund), `DummyConverter` (lokal, kostenlos) |
| Log | `var/log/typo3_kist_pdf_<hash>.log` ab INFO (jede Erzeugung) |

Regeln beim Abruf:

- `pages.tx_site_disable_sticky_pdf` gesetzt → 307 auf die Seite.
- Weitere Parameter in der URL → 307 auf `?type=8080`.
- Aktuelles PDF mit gleichem Fingerprint → Auslieferung ohne Erzeugung.
- Neu erzeugt wird nur, wenn die Seite auf ihr PDF verlinkt (Sticky-Leiste,
  Element „Dateilinks“, Datenblatt im Produkt) oder schon ein PDF hat, und
  nie mit Backend-Login oder im Workspace.
- Budget (Stunde/Tag), Sperre je PDF, Prüfung des Ergebnisses (`%PDF-`,
  `%%EOF`, Mindestgröße), atomisches Schreiben, Wartezeit nach Fehlern.
- Fehler → vorhandenes PDF, sonst HTTP 503 mit `Retry-After`; nie HTTP 500.
- Antwort mit `X-Robots-Tag: noindex, nofollow` und Canonical-Link.

## Installation

- Path-Paket `kist/pdf` (`composer.json` im Hauptrepo), hängt von
  `cloudconvert/cloudconvert-php` ab.
- Site Set `kist/pdf` (hängt von `foundation/settings` ab), eingetragen in
  `site/settings` nach `kist/product`.
- `ddev typo3 extension:setup -e kist_pdf` (Tabelle).
- Umgebung (`.env`, Vorlage `.env.dist`):

| Variable | Bedeutung |
|---|---|
| `KIST_PDF_CONVERTER` | `cloudconvert` für echte Erzeugungen, sonst Dummy |
| `KIST_PDF_CLOUDCONVERT_API_KEY` | API-Key von CloudConvert |
| `KIST_PDF_CAPTURE_BASE_URL` | Basis-URL, die CloudConvert abruft (ohne Zugangsdaten); Standard: Host der Anfrage |
| `KIST_PDF_CAPTURE_AUTH` | nur Staging: Basic-Auth `user:passwort`; geht als Header `Authorization` an CloudConvert (Option `headers`) und an den Import (nur Seiten der Capture-Basis), nie in die URL |
| `KIST_PDF_DUMMY_MODE` | nur für Tests: `slow` (5 s), `fail` (kaputtes PDF) |

Settings des Sets (`config/sites/<site>/settings.yaml`):
`kistPdf.budgetPerHour` (20), `kistPdf.budgetPerDay` (100),
`kistPdf.timeout` (60 s), `kistPdf.minimumSize` (10240 Bytes),
`kistPdf.retryDelay` (3600 s), `kistPdf.fingerprintVersion` (1, erhöhen →
alle PDFs werden beim nächsten Abruf neu erzeugt).

Darstellung (`ps14_site`): Bei `?pdf=1` (vom cHash ausgenommen) lädt
`pdf.scss` statt `site`/`print`/Inline-CSS, dazu `site-pdf.js`
(`TypoScript/Page/Pdf.setup.typoscript`, Partials `Page/Resources/*`).

## Befehle

| Befehl | Zweck |
|---|---|
| `kist:pdf:status` | Bestand je Status, Dateien, Erzeugungen in Stunde/Tag/Monat |
| `kist:pdf:delete --page=<uid> [--language=<id>] [--path=…]` | PDFs löschen (Datensatz und Datei), der nächste Abruf erzeugt neu |
| `kist:pdf:invalidate --page=… \| --path=… \| --all` | als veraltet markieren, ohne zu erzeugen |
| `kist:pdf:cleanup [--dry-run]` | Dateien gelöschter PDFs, PDFs gelöschter Seiten, temporäre Dateien entfernen (täglich) |
| `kist:pdf:import --source=<dir> [--host=…] [--check-hash=<v12-url>] [--accept-changed] [--dry-run]` | PDFs aus TYPO3 v12 übernehmen |
| `kist:pdf:fingerprint <url> [<url>] [--tokens]` | Diagnose: Fingerprint und Unterschiede zweier Seiten |

## Übernahme aus TYPO3 v12

Export (Produktion v12, nur lesend): Ordner `pdf/` mit den Dateien aus
`<var>/cache/data/pdf/` (Datei-Datum erhalten, `rsync -a`) und optional
`hashes.tsv` (`identifier`, `content` aus `cache_ps14_pdf_hash`).

`kist:pdf:import` ordnet die Dateien über den alten Schlüssel
`md5('pdf-' . scheme . host . path)` allen Seiten- und Produkt-URLs zu,
übernimmt ein PDF als „aktuell“, wenn die letzte Änderung der Seite (Seite,
Inhalte, Dateien, Produkt) nicht neuer ist als die Datei, sonst als
„veraltet“. Mit `--accept-changed` gilt jedes PDF als aktuell (Stand von v12
als IST-Zustand, keine Neuerzeugung). Abgeschnittene PDFs (ohne `%%EOF`)
werden übersprungen. Bericht als CSV in `var/log/kist-pdf-import-*.csv`.

## Anpassungen

- Rechte: Der Wizard `kistPdf_backendGroupPermissionMigration` gibt allen
  Backend-Gruppen, die Inhalte oder Produkte bearbeiten dürfen, Lese- und
  Schreibrechte auf `tx_kistpdf_document` (PDFs im Modul „Liste“ löschen).
- Neue Datensätze sind per TSconfig gesperrt
  (`mod.web_list.deniedNewTables`).
