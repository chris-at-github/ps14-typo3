# KIST Product

Produktkatalog von KIST: Produkte mit Keyfacts, technischen Merkmalen,
Systemaufbau und Luftverbrauchs-Diagramm, Produktliste mit Kategorie-Filter,
Detailansicht und Teaser. Ersetzt die v12-Extensions `entity`,
`entity_product` und `chart`.

## Funktionen

| CType / Teil | Inhalt |
|---|---|
| `kistproduct_frontend` | Produktliste (Kategorie oder Auswahl), Filter, Detail |
| `kistproduct_teaser` | Teaser (Kategorien, Produkte, Technologie, Anwendung) |
| `kistproduct_keyfacts` | Keyfacts direkt am Inhaltselement |
| `tx_kistproduct_domain_model_product` | Produkte (Ordner 51) |
| `tx_kistproduct_domain_model_keyfact` | Keyfacts (Ordner 121 oder Inline) |
| `tx_kistproduct_domain_model_feature` | Technische Merkmale (Inline) |
| `tx_kistproduct_domain_model_legend` | Legende Systemaufbau (Inline) |
| `tx_kistproduct_domain_model_{chart,dataset,chartvalue}` | Diagramme |
| `sys_category.tx_kistproduct_page` | Detailseite je Hauptkategorie |
| LinkHandler `entityProduct` | Produktlinks (Identifier wie in v12) |
| Detailansicht | Seite der Hauptkategorie, Breadcrumb, Canonical, Hreflang |
| Sitemap `kistProduct` | Detailseiten aller Produkte (`typo3/seo-sitemap`) |

## Installation

- Liegt versioniert im KIST-Hauptrepo (`packages/kist_product`),
  Path-Install über `composer.json` (`kist/product`).
- Site Set `kist/product` (hängt von `foundation/settings` ab), eingetragen
  in `site/settings` nach `foundation/settings`. Settings:
  `kistProduct.storagePid`.
- Datenübernahme aus v12: Pre-/Post-SQL in `config/migration/sql/`,
  Upgrade-Wizards `kistProduct_*` (Plugins, CType Keyfacts, `tablenames`,
  Elements → Merkmale/Legende, Backend-Gruppen, Chart-Felder
  `dataset<uid>`, Überschrift der Teaser, Kategorien der Übersetzungen).
- Kategorien gelten für alle Sprachen (`l10n_mode` `exclude`): die
  Übersetzung übernimmt sie vom Original (v12: je Sprache gepflegt).
- Routing: Route-Enhancer `KistProduct` in der Site-Konfiguration
  (`/{product}` über `slug`).
- Frontend-Bausteine (Card, Hero, Marker, Teaser, Filter, Styles, JS) liegen
  in `ps14_site`; Partial-Pfade und Bildgrößen setzt
  `Extensions/KistProduct.setup.typoscript` in `ps14_site`.

## Anpassungen

- Templates und Partials mit Key `120` überschreiben
  (`plugin.tx_kistproduct.view.*RootPaths`).
- Bildgrößen der Produktbilder kommen vom Hero
  (`tt_content.ps14_hero.settings.images.hero`), des Systemaufbaus vom Marker
  und der Technologie-Kachel vom Teaser „teaser-technology“.

- Rahmen und Abstände der Keyfacts per TSconfig in `ps14_site`
  (`TCEFORM.tt_content.*.types.kistproduct_keyfacts`).
