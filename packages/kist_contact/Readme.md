# KIST Contact

Ansprechpartner von KIST: Weltkarte der Vertriebspartner, Suche nach Land
und PLZ, vCard-Download und CSV-Import der PLZ-Zuordnung.

## Funktionen

| CType / Teil | Inhalt |
|---|---|
| `kistcontact_frontend` | Weltkarte, Tabs je Kontinent, Land → Vertriebspartner |
| `kistcontact_search` | Formular Land + PLZ, AJAX-Ergebnis, vCard |
| `tt_address.record_type` | Typfeld: `0` (Adresse), `contact` (Ansprechpartner) |
| `tx_kistcontact_domain_model_location` | PLZ-Gebiete je Ansprechpartner |
| `contact:import` | CSV-Import der PLZ-Gebiete |

## Installation

- Liegt versioniert im KIST-Hauptrepo (`packages/kist_contact`),
  Path-Install über `composer.json` (`kist/contact`).
- Site Set `kist/contact` (hängt von `foundation/settings` ab), eingetragen
  in `site/settings` nach `foundation/settings`. Settings: `kistContact.storagePid`,
  `kistContact.searchRequestPage`, `kistContact.searchRequestPageType`,
  `kistContact.vcardPageType`, `kistContact.mapFilepath`.
- Datenübernahme aus v12: Pre-/Post-SQL in `config/migration/sql/`,
  Upgrade-Wizards `kistContact_pluginMigration` und
  `kistContact_recordTypeMigration`.

## Import

`vendor/bin/typo3 contact:import` liest alle CSV-Dateien aus
`1:/import/contact/` (Spalten Anrede, Vorname, Nachname, Telefon, E-Mail,
Land, PLZ). Optionen: `--folder`, `--contact-pid` (115), `--location-pid`
(492), `--country-parent` (12), `--product-line` (203), `--dry-run`.

## Anpassungen

- Neue Datensätze im Ordner 115 sind Ansprechpartner
  (`Configuration/page.tsconfig`).
