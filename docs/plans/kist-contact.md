# Requirements

### Überblick & Ziel

Schritt 2, Punkt 5 der KIST-Migration
([kist-v14-functionality.md](kist-v14-functionality.md), Entwurf Schritt 2):
die Ansprechpartner (Extension `contact`, v12) auf v14 heben —
Weltkarte mit Vertriebspartnern je Kontinent/Land, Ansprechpartner-Suche
nach Land und PLZ (AJAX, auch im Footer jeder Seite), vCard-Download und
CSV-Import der PLZ-Zuordnung. In v14 fehlt heute alles davon: die Plugins
haben keine Rendering-Definition, die Datensätze sind nur als einfache
Adressen bearbeitbar (`record_type` hält `ps14_site` übergangsweise, siehe
[kist-address.md](kist-address.md)).

- Stand: 2026-11-26
- Quelle der Zahlen: lokale Datenbank nach `ddev pull prod-v12` und
  `ps14-migrate`, nur nicht gelöschte Datensätze.

### Bestandsaufnahme

**Code v12** (`~/www/kist-escherich-com/public/typo3conf/ext/contact`,
Vendor `Ps\Contact`, nur KIST):

| Teil | Inhalt |
|---|---|
| Plugin `contact_frontend` (`listingAction`) | Weltkarte (SVG aus `fileadmin`, `settings.listingMapFilepath`), Tabs je Kontinent (Bootstrap Tab), Tabelle Land → Vertriebspartner (Kontakte mit Kontinent und Land) |
| Plugin `contact_search` (`formAction`, `searchAction`, `vcardAction`) | Formular Land + PLZ; Länder mit PLZ-Prüfung (Regex der Kategorie) als JSON im Inline-Script (`f:format.raw`); AJAX auf Seite 118 mit `type=1548191072` → Treffer über die Standorte (`locations.country`, `locations.zip`); vCard per `type=1610142287` |
| Modell | `Contact` (tt_address, Extbase-Typ `Ps\Contact\Domain\Model\Contact`), `Location` (`tx_contact_domain_model_location`: `contact`, `country`, `zip`, `product_line`), `Country` (sys_category) |
| TCA | tt_address: Typ `Contact` (Name, Kontakt, Beschreibung), `tx_contact_locations` (Inline), `tx_contact_continent`, `tx_contact_country` (sys_category); sys_category: `tx_contact_zip_regex`, `tx_contact_country_description` |
| Command `contact:import` | CSV aus einem Storage-Ordner: Kontakt per E-Mail finden/anlegen, je Zeile ein Standort (Land, PLZ, Produktlinie 203); manuell, zuletzt 09/2026 |
| vCard | Bibliothek `jeroendesloovere/vcard` `dev-2.0.0-dev`, im Extension-Ordner gebündelt (`Vendor/`) |
| JS/SCSS | `contact.js` (Länderauswahl, PLZ-Prüfung, AJAX, Karten-Hover), `contact.scss`; in v14 bereits als Vite-Entrypoints in `ps14_site` (Schritt 1) |

**Daten:**

| Was | Anzahl |
|---|---|
| Ansprechpartner (`tt_address`, Ordner 115) | 78 (34 en), 70 mit Kontinent + Land (35 Länder, 3 Kontinente) |
| Standorte (`tx_contact_domain_model_location`) | 108.039 (108.000 mit PLZ, 35 Länder, 39 Kontakte, Produktlinie 203) |
| Kategorien mit PLZ-Regex | 3 |
| Elemente `contact_search` | 124 (Footer, colPos 20 auf der Startseite → jede Seite), 2214 (Kontakt [111]), 84 (Suchergebnis [118], Ziel der AJAX-Anfrage) + en |
| Elemente `contact_frontend` | 2212 (Kontakt [111]) + en |

**In v14 geparkt (Schritt 1):** `ps14_site`
`Configuration/TypoScript/Extensions/Step2/Contact.{constants,setup}.typoscript`
(storagePid 115, Ergebnisseite 118, Seitentyp 1548191072, Karte),
`Assets/Js/modules/contact.js`, `Assets/Scss/modules/contact.scss`,
`Assets/Svg/Embed/contact.svg`, `Partials/Components/Person.html`.

### Scope

- Karte/Liste, Suche (Formular, AJAX-Ergebnis, vCard), Footer-Suche,
  Import-Command, Backend-Formulare, Datenmigration, Markup wie v12.
- Keine Beispielseite (siehe Entscheidung 9).

Nicht im Scope: neue Funktionen (Produktlinien-Filter ist in v12
auskommentiert und bleibt aus).

### Key Decisions (entschieden 2026-11-27)

1. **Eigene Extension `kist_contact` im KIST-Hauptrepo:**
   `packages/kist_contact`, versioniert wie `ps14_site` (Ausnahme in
   `.gitignore`, Path-Install, kein eigenes Repo, keine Releases).
   Composer-Paket `kist/contact`, Namespace `Kist\Contact`. Neuer
   Extension-Key `kist_contact` (projektspezifisch, keine Kollision mit dem
   generischen Key `contact`): CTypes `kistcontact_frontend` und
   `kistcontact_search`, TypoScript `plugin.tx_kistcontact`.
2. **Plugins:** Extbase-Plugins als CTypes (`registerPlugin`, v14),
   schlanker Controller, Abfragen im Repository: Liste, Suchformular, Suche
   (ungecacht), vCard (ungecacht). AJAX-Weg wie v12 (Ergebnisseite 118 +
   Seitentyp), damit Footer und Kontakt unverändert funktionieren.
3. **Typ der Datensätze:** `tt_address.record_type` wird Typfeld (in
   `kist_contact`) mit `0` (Adresse, Standardformular inkl. `ps14_address`) und
   `contact` (Formular wie v12). Die Übergangsdefinition in `ps14_site`
   (Schritt 2.3) entfällt.
4. **Tabellen/Felder auf `tx_kistcontact_*` umbenennen:** Pre-SQL des
   Projekts (`config/migration/sql/pre/`) benennt vor dem Schema-Update um:
   `tx_contact_domain_model_location` →
   `tx_kistcontact_domain_model_location` (`RENAME TABLE`, Daten der
   108.039 Standorte bleiben), `tt_address.tx_contact_locations`,
   `_product_line`, `_continent`, `_country` und
   `sys_category.tx_contact_zip_regex`, `_country_description` →
   `tx_kistcontact_*` (`CHANGE COLUMN`). Die Sicherungstabellen
   `tx_contact_domain_model_location_221117`, `_250417`, `_260224` werden
   nicht übernommen (Post-SQL `DROP TABLE`).
5. **vCard:** eigener kleiner vCard-3.0-Generator in `kist_contact` statt der
   gebündelten Dev-Bibliothek.
6. **Import:** Command `contact:import` portieren (Ordner und PIDs als
   Optionen statt fest im Code).
7. **Länderdaten im Formular:** JSON als `data`-Attribut statt
   Inline-Script mit `f:format.raw`; `contact.js` anpassen.
8. **Datenmigration:** Wizard in `kist_contact` (`Classes/Upgrades/`):
   `list_type` `contact_frontend`/`contact_search` → CType
   `kistcontact_frontend`/`kistcontact_search`, `record_type` Klassenname →
   `contact` bzw. `0`; Tabellen/Felder per Pre-SQL (Entscheidung 4).
9. **Keine Beispielseite:** alle Elemente (Karte/Liste, Suche) liegen
   bereits auf der Kontaktseite [111]; die Footer-Suche auf jeder Seite.

10. **`tt_address.tx_contact_product_line`:** Altlast (82 Werte, weder in
    der v12-TCA noch im v12-SQL) — nicht umbenennen, per Post-SQL löschen.
11. **Icons:** Core-Icons `content-map` (Liste), `content-elements-searchform`
    (Suche), `actions-marker` (Standort) statt der eigenen v12-Icons.

12. **Keine Felder „Datensatzsammlung“/„Rekursiv“ am Plugin** (entschieden
    2026-11-28): in v12 nur der generische Plugin-Tab, bei allen Elementen
    leer; der Ordner 115 kommt zentral aus dem TypoScript. Ein Wert am
    Formular würde wegen der AJAX-Suche über Element 84 (Seite 118) nicht
    greifen.

### Risks

- Footer-Suche auf jeder Seite: Fehler betreffen alle Seiten.
- AJAX über Seitentyp: Rendering der Ergebnisseite muss in v14 nur das
  Element liefern (Seitentyp `pageType.ajaxContent` der Vorlage prüfen).
- 108.039 Standorte: Suche muss über Index laufen (`country`, `zip`).
- `record_type` als Typfeld darf die Adressen aus `ps14_address` nicht
  verändern (Typ `0`).
- Umbenennung: Pre-SQL muss vor dem Schema-Update laufen, sonst legt
  TYPO3 leere `tx_kistcontact_*`-Tabellen/-Felder an (Reihenfolge in
  `ps14-migrate` gesichert; Anzahl Standorte nach der Migration prüfen).

### Validierungsansatz

- `ps14-migrate` auf frischem Dump; Anzahl Kontakte/Standorte/Elemente.
- Vergleich mit live: Kontakt (Karte, Liste de/en), Suche mit mehreren
  Land/PLZ-Kombinationen (Treffer gleich), vCard-Inhalt, Footer.
- Backend: Ansprechpartner und Adresse öffnen/speichern.

# Tasks

### Task 1: Plan
Bestandsaufnahme, Entscheidungen, Beispielvarianten.

### Task 2: Extension, Backend und Datenmigration
`packages/kist_contact` (Metadaten, Path-Install, Linter), Typfeld, TCA
Kontakt/Standort/Kategorie (`tx_kistcontact_*`), Labels; Pre-SQL
(Umbenennung), Post-SQL (Sicherungstabellen), Wizard. Danach
`ddev snapshot` (Rückfallpunkt), `ddev pull prod-v12` und `ps14-migrate`,
Anzahl Kontakte/Standorte/Elemente prüfen — Task 3 und 4 arbeiten auf
echten Daten.

### Task 3: Plugins
Liste, Formular, Suche, vCard, Templates (v12-Markup), JS/SCSS.

### Task 4: Import
Command `contact:import`.

### Task 5: Vergleich mit live
Vergleich mit live (Validierungsansatz); erneuter Pull und `ps14-migrate`
nur, wenn sich Pre-SQL oder Wizard seit Task 2 geändert haben.

### Task 6: Bereinigung und Doku
Step2-Dateien, Plan, Merge.

# Status

| Task | Stand | Commit |
|---|---|---|
| 1 Plan | erledigt 2026-11-27: Entscheidungen 1–12 (eigene Extension im Hauptrepo, keine Beispielseite); Key `kist_contact`, Tabellen/Felder `tx_kistcontact_*` (Pre-SQL) | siehe Commits |
| 2 Extension, Backend, Datenmigration | erledigt 2026-11-27: `packages/kist_contact` (Path-Install, TCA Typfeld `record_type` 0/contact, Standort, Kategorie, Plugins als CTypes, Labels), Wizards `kistContact_pluginMigration`/`kistContact_recordTypeMigration`, Pre-SQL `0020_contact_rename_to_kistcontact`, Post-SQL `0020_drop_contact_leftovers`, Übergang in `ps14_site` entfernt. Snapshot `before-contact-migration-20261127`, Pull + `ps14-migrate` OK: 108.034 Standorte (+5 gelöscht = 108.039), 78 Ansprechpartner (70 mit Kontinent + Land), 2× `kistcontact_frontend`, 6× `kistcontact_search`, 3 PLZ-Regex, Indizes `search` (country, zip) und `contact` | 8e14ed4 |
| 3 Plugins | erledigt 2026-11-27: `ContactController` (listing, form, search, vcard), Modelle `Contact`/`Country`/`Location`, `ContactRepository` (Suche ohne Sprachfilter + gemischtes Overlay wie v12), `CountryRepository` (QueryBuilder), `VcardService` (vCard 4.0 wie v12, zusätzlich `FN`, Dateiname klein/mit Bindestrichen), `kc:format.host`, Templates im v12-Markup (Rahmenklasse `ce-contact-*` per `frameTypeClass`, Header im Plugin), AJAX über Seite 118 + `pageType.ajaxContent` (nur Plugin-Ausgabe per Bedingung), vCard-Seitentyp 1610142287 (`PropagateResponseException`), Länder als `data-countries`, `contact.js` angepasst, TypoScript `ps14_site/Extensions/KistContact.*`, Step2-Contact entfernt. Vergleich live: Weltkarte de/en identisch (nur Attributreihenfolge), Suche 8 Kombinationen × de/en identisch, vCard de/en 200, unbekannter Kontakt 404. Offen: JS im Browser (kein Headless-Browser), Backend-Formulare | siehe Commits |
| 4 Import | erledigt 2026-11-27: `contact:import` (`#[AsCommand]`, QueryBuilder), Optionen `--folder`, `--contact-pid`, `--location-pid`, `--country-parent`, `--product-line`, `--dry-run`; liest alle CSV-Dateien des Ordners (v12: nur die erste), v12-Fehler beim Merken neuer Kontakte (Spalte `email` statt `e-mail`) behoben. Dry-Run mit `Kontakte_DE-AT_221116_3.csv`: 37.337 Zeilen, 37.137 PLZ-Gebiete, 200 übersprungen | siehe Commits |
| 5 Vergleich mit live | erledigt 2026-11-27 (ohne Backend): Weltkarte de/en, Suche 8 Land/PLZ-Kombinationen × de/en, Footer-Suche de/en (nur beabsichtigte Unterschiede: `aria-label` am Button, eindeutige Feld-IDs, Header ohne leeren Layout-Modifier), Länderliste de/en identisch (PLZ-Regex aus der Standardsprache, `l10n_mode = exclude`), vCard de/en; kein erneuter Pull nötig. Offen für den Nutzer: Backend-Formulare (MCP nach dem Pull nicht erreichbar, Key neu erzeugen), JS im Browser (Länderauswahl, PLZ-Prüfung, Karte ↔ Tabs) | siehe Commits |
| 6 Bereinigung und Doku | erledigt 2026-11-28: Gegenprüfung durch den Nutzer OK (Backend, Frontend), Step2-`Contact.*` entfernt, Merge nach `kist-escherich` | siehe Commits |
