# KIST News

Erweiterung von `georgringer/news` für KIST: Event-Typ mit Datum, Uhrzeit
und Ort, Karten-Layouts, Robots der Detailseite und Breadcrumb.

## Funktionen

| Teil | Inhalt |
|---|---|
| Felder `tx_kistnews_*` | Keine Detailseite, Ort, Event-Datum/-Uhrzeit, Layout |
| News-Typ `3` (Event) | Formular mit Terminen, Ort und Link |
| Modelle `News`, `Event` | Extbase-Subklassen von news, `formattedEventDate` |
| `NewsDetailListener` | `index, follow` für News mit Detailseite |
| `BreadcrumbProcessor` | Titel der News als letzter Breadcrumb-Eintrag |
| `EventDateHook` | Startdatum → `datetime` (Sortierung) |

## Installation

- Liegt versioniert im KIST-Hauptrepo (`packages/kist_news`), Path-Install
  über `composer.json` (`kist/news`).
- Site Set `kist/news` (hängt von `georgringer/news` ab), eingetragen in
  `site/settings` vor `foundation/settings`. Die Breadcrumb
  (`BreadcrumbProcessor`) bindet `ps14_site` ein (`News.setup.typoscript`),
  weil `navigation.breadcrumb` aus `ps14_foundation` kommt.
- Datenübernahme aus v12: Pre-SQL
  `config/migration/sql/pre/0030_news_rename_to_kistnews.sql`.

## Anpassungen

- Vorgaben der Ordner 246 (News) und 249 (Events), LinkHandler `txNews`:
  `Configuration/page.tsconfig`.
- Templates: `ps14_site/Resources/Private/Extensions/News/`.
