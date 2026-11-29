# Requirements

### Überblick & Ziel

Schritt 2, Punkt 4 der KIST-Migration
([kist-v14-functionality.md](kist-v14-functionality.md), Entwurf Schritt 2):
den Produktkatalog auf v14 heben. Dazu gehören die Produktlisten mit
Kategorie-Filter, die Produkt-Detailseiten (Layouts Standard,
Reinigungsmaschinen und Zubehör, Luftverbrauchs-Diagramm, Keyfacts,
technische Merkmale, Systemaufbau), die Produkt-Teaser, das Element
„Keyfacts“, Produktlinks im RTE, Routing, Breadcrumb, Canonical, Hreflang,
Seitentitel und Sitemap. In v14 fehlt heute alles davon: Die Plugins haben
keine Rendering-Definition, die Produktdatensätze haben keine TCA.

Vorgaben des Nutzers (2026-11-28):

- `entity` (Basis-Extension, sonst nur noch in einem anderen Projekt im
  Einsatz) darf mit der Produkt-Extension zusammengelegt werden.
- `chart` muss nicht mehr eigenständig sein und wird in die
  Produkt-Extension integriert.
- Der Import (`entity_product_import`, `external_import`, `svconnector`,
  `svconnector_json`) wird vorerst **nicht** migriert.

- Stand: 2026-11-28
- Quelle der Zahlen: lokale Datenbank nach `ddev pull prod-v12` und
  `ps14-migrate` (Tabellen ohne v14-TCA sind unverändert vom
  Produktions-Dump), nur nicht gelöschte Datensätze.

### Bestandsaufnahme

**Code v12** (`~/www/kist-escherich-com/public/typo3conf/ext/`):

| Extension | Repo / Version | Inhalt |
|---|---|---|
| `entity` (`Ps\Entity`) | `ps-entity` 2.0.0 | Tabelle `tx_entity_domain_model_entity` (Basisfelder, SEO, Social Media, Relationen `related`, `parent`), Typfeld `tx_extbase_type`, Plugin `entity_frontend` (list/show), `EntityController` (Demand, Pagination), `EntityRepository`, Breadcrumb-Processor, Canonical/Hreflang-Listener, `PageTitleProvider`, `RecordsXmlSitemapDataProvider`, `uri.entity`-ViewHelper, `sys_category.tx_entity_page` |
| `entity_product` (`Ps\EntityProduct`) | `ps-entity-product` 2.0.0 | Typ `Product` der Entity-Tabelle mit KIST-Feldern (technische Daten, Zeichnungen, Technologie, Keyfacts, Luftverbrauch, Systemaufbau, technische Merkmale, Optionen, Layout), Plugins `entityproduct_frontend` (listing/show mit Filter), `entityproduct_teaser`, `entityproduct_keyfact` (ungenutzt), CType `entityproduct_keyfacts` (Inline `tx_entityproduct_domain_model_keyfact`), `ProductProcessor` (Detailansicht im Seiten-Layout über Bedingung), LinkHandler `entityProduct` (Typolink-UserFunc: Detailseite über `master_category` → `sys_category.tx_entity_page`), ke_search-Indexer, Varianten/Attribute/Konfigurator (in v12 per TSconfig deaktiviert) |
| `chart` (`Ps14\Chart`) | `ps14-chart` 2.0.0 | Tabellen Chart, Dataset, Value; Werte als `pi_flexform` mit dynamischer Datenstruktur je Chart (Event-Listener in `entity_product`), DataHandler-Hook `ValueRecordFlexformProcessingService`, `FloatEvaluation`, `LineChartDataProvider`, Chart.js-Partials |
| `entity_product_import` | `ps14-entity-product-import` 1.0.0 | Import über `external_import`/`svconnector_json`, Feld `token` an Produkt und Keyfact — **nicht im Scope** |

Filter-Framework aus dem alten `ps14_site` (nur vom Produktkatalog
genutzt): `Service\FilterService`, `Filter\DataProvider\{Abstract,
Category, CategoryTree}DataProvider`, `CategoryWhitelistDataProvider`
(entity_product), AJAX-JS `components/filter.js`.

**Daten:**

| Was | Anzahl |
|---|---|
| Produkte (`tx_entity_domain_model_entity`, Ordner 51, alle Typ `Product`) | 86 + 86 en (85 gelöscht); Layout leer 142, `cleaning-machines` 22, `accessories` 8 |
| Produktfelder mit Daten | `master_category` 172, `technical_data` 171, `meta_description` 172, `subtitle` 164, `technology` 128, `related` 124 (519 MM-Zeilen `tx_entity_entity_entity_mm`), `air_consumption_data` 65, `options` 28, `tx_chart_chart` 26, `technical_features_description` 22, `air_consumption_fallback` 19, `variant_title` 6, `og_*` 2, `twitter_*` 1, `token` 172 (Import) |
| Produktfelder ohne Daten | `parent`, `files`, `teaser`, `seo_title`, `canonical_url`, `no_index`, `accesories_description`, `attributes`, `variants`, `accessories`, `show_configurator`, `configurator_*`, `grouped_attributes`; `applications` 1 MM-Zeile (Feld hat in v12 keine TCA-Anzeige) |
| Dateien (`sys_file_reference`) | `image` 550, `technical_drawings` 272, `system_installation_media` 22, `media` 20, `media_preview` 14, `og_image` 2 |
| Kategorien (`sys_category_record_mm`, Feld `categories`) | 1.574; `sys_category.tx_entity_page` 14 Kategorien |
| Elements am Produkt (`tx_foundation_domain_model_elements`) | `system_installation_legend` 166, `technical_features` 92 (92 `media`-Dateien) |
| Keyfacts (`tx_entityproduct_domain_model_keyfact`) | 436 (340 im Ordner 121 über 682 MM-Zeilen an Produkten, 96 inline an Inhaltselementen in 13 Ordnern) |
| Charts | 6 Charts, 18 Datasets, 1.464 Werte (alle an Produkten) |
| Varianten, Attribute, Attributwerte/-optionen | 0 |
| Elemente `entityproduct_frontend` | 27 (de/en) auf 14 Produktlisten-Seiten (z. B. [61] Aufladesysteme, [165] Zubehör); Quelle `records` 17, `categories` 6, leer 4 |
| Elemente `entityproduct_teaser` | 199 (de/en); Quelle `records` 165, `categories` 32, `application` 2 |
| Elemente `entityproduct_keyfacts` (CType) | 25 |
| `entity_frontend`, `entityproduct_keyfact` | 0 |
| Produktlinks `t3://record?identifier=entityProduct` | 62 in Produkttexten (`long_description`, `technical_data`), 20 Seiten (Link-Seiten, Wizard `ps14Site_pageTypeLinkMigration` aus Schritt 1), 0 in `tt_content` |
| Sicherungstabellen | `tx_entity_domain_model_entity_250226`, `_250303`, `tx_chart_domain_model_value_220718` |

Weitere Fundstellen:

- Routing v12 (`sites/kist-escherich/config.yaml`): `EntityProductFrontend`
  (Extbase, ohne `limitToPages`, `PersistedAliasMapper` auf `slug`).
- Seite 183 „Individuelles Produkt“ (Setting `pages.individualProduct`,
  Option `hideIndividualProduct` im Plugin).
- Nach diesem Schritt nutzt nur noch der Produktkatalog das Elements-IRRE.
  Die übrigen 468 Zeilen (Akkordeon, Tabs, Werte, Marker, Timeline) sind
  bereits migrierte Quellen aus Schritt 2.1.

**In v14 geparkt (Schritt 1):** `ps14_site`
`Configuration/TypoScript/Extensions/Step2/EntityProduct.{constants,setup}.typoscript`
(storagePid 51), `Layouts/Page/Product.html`, Backend-Layout `product`,
`Partials/Filter/*`, `Assets/Scss/modules/{product-frontend,product-keyfact,chart}.scss`,
`Assets/Scss/definitions/_filter.scss`,
`Assets/Js/modules/{entity-product,chart}.js`, `Assets/Js/vendors/chart.js`,
`Assets/Js/components/filter.js`, `Svg/Embed/filter.svg`, TSconfig-Vorgaben
`entityproduct_keyfacts` (Rahmen, Abstände), Setting
`pages.individualProduct`.

### Scope

- Produktdatensätze inkl. Keyfacts, Charts, technischer Merkmale und
  Systemaufbau-Legende (Backend-Formulare, Datenmigration).
- Plugins Produktliste (mit Filter), Detailansicht, Teaser, Element
  „Keyfacts“; Markup wie v12.
- LinkHandler, Routing, Breadcrumb, Canonical, Hreflang, Seitentitel,
  Sitemap.

Nicht im Scope:

- Import (`entity_product_import`, `external_import`, `svconnector*`); das
  Feld `token` bleibt erhalten, damit ein späterer Import die Datensätze
  wiederfindet.
- ke_search-Indexer `ProductIndexer`: kommt mit Punkt 8 (Suche), wird bis
  dahin geparkt.
- Varianten, Attribute, Konfigurator, Zubehör-Relation (ohne Daten, in v12
  deaktiviert).
- Die Repos `ps-entity`, `ps-entity-product` und `ps14-chart` bleiben
  unverändert (das andere Projekt nutzt `entity` weiter).

### Key Decisions (entschieden 2026-11-28)

1. **Eigene Extension `kist_product` im KIST-Hauptrepo:** wie
   `kist_contact`/`kist_news` unter `packages/kist_product`, versioniert wie
   `ps14_site` (Ausnahme in `.gitignore`, Path-Install, keine Releases),
   Composer-Paket `kist/product`, Namespace `Kist\Product`, Set
   `kist/product` (hängt von `foundation/settings` ab). `entity`,
   `entity_product` und `chart` gehen darin auf, ohne Basisklassen-Ebene
   (eine Tabelle, ein Modell `Product`).
   Alternative: gemeinsames Paket `ps14_product` als eigenes Repo. Lohnt
   sich nicht, solange das andere Projekt nicht auf v14 geht.
2. **Tabellen und Felder umbenennen** (Pre-SQL `RENAME TABLE IF EXISTS`,
   `RENAME COLUMN IF EXISTS`, vor dem Schema-Update):
   - `tx_entity_domain_model_entity` → `tx_kistproduct_domain_model_product`
   - `tx_entityproduct_domain_model_keyfact` → `tx_kistproduct_domain_model_keyfact`
   - `tx_chart_domain_model_{chart,dataset,value}` → `tx_kistproduct_domain_model_{chart,dataset,chartvalue}`
   - MM: `tx_entity_entity_entity_mm` → `tx_kistproduct_product_related_mm`,
     `tx_entityproduct_product_keyfact_mm` → `tx_kistproduct_product_keyfact_mm`
   - Felder: `tx_chart_chart` → `chart`, `tx_chart_values` →
     `chart_values`, `tx_chart_domain_model_value.tx_entityproduct_product`
     → `product`, `sys_category.tx_entity_page` → `tx_kistproduct_page`,
     `tt_content.tx_entityproduct_keyfacts` → `tx_kistproduct_keyfacts`
   - Verweise auf die alten Tabellennamen per **Wizard**:
     `sys_file_reference.tablenames`, `sys_category_record_mm.tablenames`
     (in Task 2 prüfen, ob FlexForm-Werte `settings.records` Tabellennamen
     enthalten), danach Referenzindex aktualisieren. Die gespeicherten
     Links bleiben unverändert (siehe 7).
3. **Typfeld entfällt:** `tx_extbase_type` hat nur den Wert `Product`. Die
   neue Tabelle bekommt einen einzigen Typ und kein Typfeld mehr.
4. **Felder ohne Daten und ohne Funktion entfallen** (Post-SQL, nur die in
   diesem Schritt migrierten Quellen): Varianten/Attribute/Konfigurator
   inkl. ihrer 7 Tabellen und 6 MM-Tabellen, `parent`, `applications` inkl.
   MM (1 Zeile ohne Formular), `accessories`, `accesories_description`,
   `files`, `teaser`, `tx_extbase_type`, Sicherungstabellen. Behalten
   werden die SEO- und Social-Media-Felder (`seo_title`, `canonical_url`,
   `no_index`, `no_follow`, `sitemap_*`, `og_*`, `twitter_*`) für Canonical
   und Sitemap, außerdem `token` als `passthrough`.
5. **Elements → eigene Inline-Tabellen:**
   `tx_kistproduct_domain_model_feature` (technische Merkmale, Titel,
   Beschreibung, Bild) und `tx_kistproduct_domain_model_legend`
   (Systemaufbau-Legende). Der Wizard übernimmt die uid der Elements, damit
   die Dateireferenzen (`media`) gültig bleiben, setzt `tablenames` um und
   berechnet die Zähler neu. Danach braucht kein Modul mehr das
   Elements-IRRE: `MIGRATION_SKIP_COLUMNS` für `record_type` entfällt, und
   `tx_foundation_domain_model_elements` kann per Post-SQL gelöscht werden
   (eigene Rückfrage, da es alle Module aus 2.1 betrifft).
6. **Chart integriert:** Tabellen Chart/Dataset/Wert in `kist_product`.
   Die Werte bleiben FlexForm mit dynamischer Datenstruktur je Chart
   (Event-Listener `AfterFlexFormDataStructureIdentifierInitializedEvent`
   / `BeforeFlexFormDataStructureParsedEvent`), damit die 1.464 Werte ohne
   Umbau übernommen werden. Der DataHandler-Hook bleibt Hook (es gibt kein
   PSR-14-Gegenstück), `FloatEvaluation` bleibt. Abweichung (Task 3): v14
   lehnt numerische FlexForm-Feldnamen ab (v12: Datenreihen-uid `1`), die
   Felder heißen daher `dataset<uid>` (Wizard
   `kistProduct_chartValueFieldMigration`); die uid bleibt die Zuordnung zur
   Datenreihe. FlexForm ist gewollt: Die
   Eingabefelder eines Werts hängen vom gewählten Chart ab. Ein anderes
   Datenmodell prüft die Optimierungsliste (P14).
7. **LinkHandler:** Identifier `entityProduct` bleibt (82 gespeicherte
   Links, vgl. `txNews` bei News), Tabelle neu. Die Detailseite wird wie in
   v12 über `master_category` → `sys_category.tx_kistproduct_page`
   bestimmt, im v14-Typolink-Weg (`config.recordLinks` mit eigenem
   `typolink.userFunc` oder ein eigener LinkBuilder; Entscheidung in Task
   4 nach Test).
8. **Plugins als CTypes** (Wizard auf Basis
   `AbstractListTypeToCTypeUpdate`, inkl. `be_groups`):
   `entityproduct_frontend` → `kistproduct_frontend`,
   `entityproduct_teaser` → `kistproduct_teaser`, CType
   `entityproduct_keyfacts` → `kistproduct_keyfacts`. Die Rahmenklassen
   bleiben `ce-entityproduct-*` (`frameTypeClass.override`), damit SCSS/JS
   unverändert passen. `entity_frontend` und `entityproduct_keyfact` (ohne
   Elemente) entfallen. FlexForms ohne `TCEforms`-Ebene (v14).
9. **Filter-Framework in `kist_product`** statt in `ps14_site`, weil nur
   der Produktkatalog es nutzt; Partials `Filter/*` ziehen mit um.
10. **Routing** in `config/sites/ps14/config.yaml`: Extbase-Enhancer für
    `KistProduct`/`Frontend`, gleiche URL-Struktur wie live
    (`PersistedAliasMapper` auf `slug`). Der Argument-Namespace ändert sich
    (`tx_kistproduct_frontend`), die sprechenden URLs bleiben gleich.
    Weiterleitungen sind nicht nötig (Vergleich in Task 5).
11. **Sitemap:** eigener Sitemap-Provider (Detailseite je Produkt über die
    Hauptkategorie wie beim Link) im Set `kist/product` über
    `typo3/seo-sitemap`. Vergleich der URL-Listen mit live.
12. **Keine Beispielseiten**, wie bei Kontakt. Alle Plugins
    liegen auf echten Seiten (14 Produktlisten, 86 Detailseiten,
    Teaser auf Technologie-Seiten, Keyfacts auf 25 Seiten). Alternativ
    eine Seite „Produktkatalog“ unter [29] mit einem Teaser (Quelle
    `records`) und einem Keyfacts-Element (nicht gewählt).

### Risks

- Umbenennung: Pre-SQL muss vor dem Schema-Update laufen, sonst legt
  TYPO3 leere Tabellen an (Anzahl Produkte/Werte/Keyfacts nach der
  Migration prüfen).
- Dateireferenzen und Kategorien hängen an `tablenames`: Ein Fehler im
  Wizard nimmt den Produkten Bilder und Filter-Kategorien.
- Die Detailansicht ersetzt über eine TypoScript-Bedingung Seiten-Layout,
  Body-Klasse und Breadcrumb; das muss mit den Site Sets zusammenspielen
  (Ladereihenfolge `kist/product` nach `foundation/settings`).
- Luftverbrauchs-Diagramm: dynamische FlexForm-Datenstruktur im Backend
  (Formular muss je Chart die richtigen Datasets zeigen).
- Elements löschen betrifft alle Module aus Schritt 2.1 (nur nach
  ausdrücklicher Freigabe).

### Validierungsansatz

- `ps14-migrate` auf frischem Dump; Anzahl Produkte (de/en), Dateien je
  Feld, Kategorien, Keyfacts, Chart-Werte, Merkmale/Legende, Elemente je
  CType.
- Vergleich mit live je Element-ID (de/en): 14 Produktlisten (mit und ohne
  Filter, AJAX-Antwort des Filters), alle 86 Detailseiten,
  Teaser-Elemente, Keyfacts-Elemente, Produktlinks im RTE und auf
  Link-Seiten, Breadcrumb, Canonical, Hreflang, `<title>`, Sitemap-URLs.
- Backend: Produkt, Keyfact, Chart/Werte öffnen und speichern (über MCP
  oder durch den Nutzer).
- Browser durch den Nutzer: Filter, Bildergalerie, Diagramm, Modals.

# Tasks

### Task 1: Plan
Bestandsaufnahme, Entscheidungen, Beispielvarianten.

### Task 2: Extension, Backend und Datenmigration
`packages/kist_product` (Metadaten, Path-Install, Set, Linter), TCA für
Produkt, Keyfact, Chart/Dataset/Wert, Merkmal, Legende, `sys_category`,
`tt_content` (CTypes, FlexForms), Labels, Icons; Pre-SQL (Umbenennung),
Post-SQL (Altlasten), Wizards (Plugins → CTypes, `tablenames`,
Elements → Merkmale/Legende). Danach `ddev snapshot`, `ddev pull prod-v12`
und `ps14-migrate`, Zahlen prüfen — Task 3 und 4 arbeiten auf echten
Daten.

### Task 3: Chart
FlexForm-Datenstruktur je Chart (Event-Listener), DataHandler-Hook,
`FloatEvaluation`, Datenaufbereitung für Chart.js, Partials.

### Task 4: Frontend
Controller (Liste, Detail, Teaser), Repository mit Demand, Filter-Framework,
`ProductProcessor`, Keyfacts-Element, Templates im v12-Markup, LinkHandler,
Routing, Breadcrumb, Canonical, Hreflang, Seitentitel, Sitemap, Assets
(Vite-Entrypoints aus Schritt 1 einbinden), Step2-TypoScript ablösen.

### Task 5: Vergleich mit live
Vergleich mit live (Validierungsansatz); erneuter Pull und `ps14-migrate`
nur, wenn sich Pre-SQL oder Wizards seit Task 2 geändert haben.

### Task 6: Bereinigung und Doku
Step2-Dateien, `ProductIndexer` für Punkt 8 parken, Optimierungsliste,
Skill-Learnings, Plan, Merge nach `kist-escherich` (nach Freigabe).

# Status

| Task | Stand | Commit |
|---|---|---|
| 1 Plan | erledigt 2026-11-28: Bestandsaufnahme, Entscheidungen 1–12 freigegeben (eigene Extension `kist_product`, Import nicht im Scope, keine Beispielseiten), Chart-Datenmodell als P14 in der Optimierungsliste | siehe Commits |
| 2 Extension, Backend, Datenmigration | erledigt 2026-11-28: `packages/kist_product` (TCA Produkt, Keyfact, Merkmal, Legende, Chart/Datenreihe/Wert, `sys_category`, `tt_content` mit CTypes und FlexForms ohne `TCEforms`, Labels en/de, Core-Icons, Set `kist/product`, LinkHandler-TSconfig), Pre-SQL `0040`, Post-SQL `0030`, Wizards `kistProduct_{plugin,keyfactsContentType,tableName,elements,backendGroup}Migration`. Frischer Pull + `ps14-migrate` ohne Fehler; Zahlen = Bestandsaufnahme (172 Produkte, 436 Keyfacts, 6 Charts/18 Datenreihen/1.464 Werte, 1.574 Kategorien, 880 Dateien, 27/199/25 Elemente). Abweichung: 88 statt 92 Merkmale und 160 statt 166 Legendeneinträge — die fehlenden hängen am nicht existierenden Produkt 2898 (Waisen, nicht übernommen). Backend-Gruppen: Tabellen/Felder umbenannt, Merkmal/Legende mit den Rechten der Elements ergänzt, entfallene Plugins entfernt. Referenzindex nach der Migration neu aufgebaut (`referenceindex:update`, freigegeben; keine Verweise auf alte Tabellen mehr) — seitdem Schritt von `ps14-migrate` (ps14_migration `feature/reference-index`). `air_consumption_fallback` (per JS gespeichertes Chart-Bild, nicht mehr benötigt) per Post-SQL gelöscht, JS-Block und SCSS-Regeln (`product--air-consumption-fallback*`) aus `ps14_site` entfernt; die Fluid-Section `Fallback` aus `Partials/Product/AirConsumption.html` wird in Task 4 nicht übernommen. Backend-Felder per MCP geprüft (Task 3) | siehe Commits |
| 3 Chart | erledigt 2026-11-28: Event-Listener `ChartValueFlexFormListener` (Datenstruktur je Chart, Feld `valueAxisX` + je Datenreihe `dataset<uid>`), `FloatEvaluation` (deutsche Schreibweise), DataHandler-Hook `ChartValueHook` (Titel aus der X-Achse, Werte an Übersetzungen), Modelle `Chart`/`Dataset`/`ChartValue`, `LineChartDataProvider` (Chart.js-Daten, Werte auf 2 Stellen), Partials `Chart/{Configuration,Legend,LineChart}`. v14 lehnt numerische FlexForm-Feldnamen ab (TypeError in `FlexFormTools::migrateFlexField`): Wizard `kistProduct_chartValueFieldMigration` benennt die Felder um (1.616 Werte inkl. gelöschter). Speichertest per MCP (Wert 1, `140,6` → `140.6`, Übersetzung synchronisiert). Prüfung vorab (Task 2): alle Felder der v12-TCA vorhanden, FlexForm-Schlüssel der 226 Plugins passen; `settings.titleType` (183 Teaser, nicht im v12-FlexForm, aber im Listing-Template gelesen) → Wizard `kistProduct_teaserTitleTypeMigration` überträgt ihn nach `tx_foundation_elements_header` (32× 2, 23× 3) und entfernt ihn aus dem FlexForm; Task 4 liest das foundation-Feld wie der Teaser in `ps14_site`. Speichern im Backend vom Nutzer bestätigt. Fehler beim Öffnen des Produkts behoben: `ORDER BY` in `foreign_table_where` (Kategorien, Keyfacts) ohne `{#…}`-Quoting, sonst erkennt der Core es nicht und hängt es an das WHERE. Offen: Frontend in Task 4 | siehe Commits |
| 4 Frontend | erledigt 2026-11-29: Modelle (`Product`, `ProductCategory`, `KeyFact`, `Feature`, `Legend`, Chart-Modelle; Tabellen explizit gemappt, da der Namespace `Kist\Product` sonst `tx_product_*` ergibt), `ProductRepository` mit `ProductDemand`, `ProductController` (Liste, Detail, Teaser), `FilterService` (Kategorie-Baum mit Whitelist, Feldnamen und Kennungen wie v12), ViewHelper `kp:uri.product`, `ProductLinkService` (Detailseite über `master_category` → `sys_category.tx_kistproduct_page`), LinkHandler per `config.recordLinks.entityProduct` mit `USER` (`#[AsAllowedCallable]`, Entscheidung 7), Route-Enhancer `KistProduct`, Breadcrumb- und Detail-Processor, `ProductSeoListener` (Canonical, Hreflang), `ProductPageTitleProvider`, Meta-Tags, Sitemap-Provider `kistProduct`, Templates im v12-Markup mit `vite:asset`, CType `kistproduct_keyfacts`, Step2-TypoScript entfernt. Projektteil in `ps14_site`: `Extensions/KistProduct.setup.typoscript` (Partial-Pfade, Bildgrößen, Bedingung der Detailansicht), Hero-Bildgrößen und `lib.kistProductTechnology` in `Ps14Modules`/`Ps14Menu` (Ladereihenfolge der Importdateien), Fallback des Technologie-Buttons in `Partials/Teaser/Layout/Technology.html` (wie v12 `getTeaserReadmore()`). Datenreparatur per MCP: Keyfacts von Produkt 10 wiederhergestellt (beim Speichern mit dem `ORDER BY`-Fehler geleert) | siehe Commits |
| 5 Vergleich mit live | erledigt 2026-11-29 (strukturell: Klassen, Links, Texte im `<main>`): 21 Produktlisten de/en identisch (inkl. Filter, Kennungen, Geschwister-Navigation, Detail-Links, AJAX-Antwort des Filters), 188 Detailseiten de/en (166 + 22 Zubehör) identisch bis auf die 20 Reinigungsmaschinen (siehe Abweichungen), Diagramm-Daten identisch, Produkt-Elemente auf 174 Seiten mit Teaser/Keyfacts identisch, Sitemap de/en je 81 URLs identisch, Canonical/Hreflang/Breadcrumb/`<title>`/Meta-Tags identisch (auch Canonical auf die Hauptkategorie bei Aufruf über eine Nebenkategorie), RTE-Produktlinks identisch. Kein neuer Pull (Nutzer); die neuen Wizards liefen lokal | – |
| 6 Bereinigung und Doku | erledigt bis auf Merge 2026-11-29: Step2-Dateien entfernt (im Commit 879553d mit enthalten), Readme, Plan, Optimierungsliste (P15–P18), Skill-Learnings auf `main` (1e08311 → `kist-escherich` 20f8f6a → Feature 2834bc7). Frischer `ddev pull prod-v12` + `ps14-migrate` (2026-11-29, Snapshot `product-catalog-task5-20261129` davor): ohne Fehler, Zahlen = Bestandsaufnahme, beide neuen Wizards gelaufen (1.616 Chart-Werte, 314 Teaser inkl. gelöschter); Vergleich auf den frischen Daten unverändert (Listen, Details, Elemente, Sitemap). MCP nach dem Pull ohne API-Key (neu registrieren). Elements-Tabelle bleibt vorerst (Nutzer). Offen: Merge nach `kist-escherich` (Freigabe) | siehe Commits |

# Abweichungen von live (Task 5)

- Reinigungsmaschinen (Layout `cleaning-machines`, 20 Seiten de/en):
  v12 übergab den technischen Zeichnungen einen nicht vorhandenen
  Settings-Pfad (`settings.xo.modules.entityproduct.technicalDrawings`),
  live verlinkt daher das Originalbild ohne Größen. v14 nutzt die
  Bildgrößen der anderen Layouts (bewusst, v12-Fehler).
- Hero-Bilder: live hat eine doppelte `<source>` für `min-width: 0px`
  (v12-Partial), v14 nicht.
- Labels der Lightbox (technische Zeichnungen) sind in v14 auch deutsch
  übersetzt (v12: englischer Text auf deutschen Seiten).
- Link-Seiten auf Produkte (Seiten 166/258, doktype 3): in Menüs
  `target="_blank"`, da der v14-Core Link-Seiten mit Nicht-Seiten-Ziel als
  externen Link behandelt (`config.extTarget`). Betrifft vermutlich alle
  Link-Seiten mit Record-Links → P15. Der direkte Aufruf der Link-Seiten
  (`/produkte/produktfamilien/*`) leitet in v14 auf das Produkt um (live:
  Seite mit Inhalt).
- Teaser mit Quelle `application` (2 Elemente auf Vorlagenseiten) bleiben
  leer: die Relation `applications` hatte keine Daten und entfiel
  (Entscheidung 4); live zeigen sie ebenfalls keine Produkte.
- Body-Klasse der Detailansicht `page--layout-0` ohne `page` und
  Detail-Links auf die Seite der gespeicherten Produktreihe (auch bei
  Quelle `records`) wie live übernommen (v12-Eigenheiten).
- Kategorien der Produkte (2026-11-29, Entscheidung des Nutzers nach dem
  MCP-Test): `l10n_mode` `exclude`, die Übersetzung übernimmt sie vom
  Original. Wizard `kistProduct_categoryTranslationMigration` gleicht die
  v12-Daten an (7 von 86 Übersetzungen wichen ab, meist fehlende
  Produktfamilie oder Filterwerte; UNIMASTER 160 und SMART ION 100 hatten
  eigene Filterwerte).

# Learnings für die Skills (eingetragen 2026-11-29, 1e08311)

- TYPO3 v14 lehnt numerische FlexForm-Feldnamen ab (TypeError in
  `FlexFormTools::migrateFlexField`) — Präfix per Wizard.
- `foreign_table_where` erkennt `ORDER BY` nur ohne `{#…}`-Quoting; sonst
  SQL-Fehler beim Öffnen des Formulars, und Speichern leert die Relation
  (Datenverlust).
- Leere FlexForm-Datenstruktur `<el></el>` erzeugt Warnungen im
  `RelationMapBuilder` — mindestens ein Feld als Fallback.
- `userFunc` in TypoScript braucht in v14 `#[AsAllowedCallable]`.
- Extbase leitet Tabellennamen aus dem Namespace ab (`Kist\Product` →
  `tx_product_*`): bei Extension-Keys mit Vendor-Präfix alle Modelle mappen.
- Importdateien in `ps14_site/…/Extensions/` laden alphabetisch: Kopien
  (`<`) aus später geladenen Dateien sind leer.
- Strikte Sprach-Fallbacks: Auswahl fester Datensätze (uids der
  Standardsprache) braucht `setRespectSysLanguage(false)`; nicht übersetzte
  Relationen (z. B. Kategorien) sind in der Übersetzung `null`.
- Core-`FileReference` statt Extbase-Referenz in Partials zeigt die
  Beschreibung als Bildunterschrift (v12 übergab Extbase-Objekte).
- Inline-Fluid in `<script>` mit JS-Objekt-Klammern wird nicht geparst:
  Werte als Variable vorbereiten und mit `fo:json.encode` ausgeben.
- Strukturvergleich mit live (normalisierte Klassen-, Link- und
  Textfolge des `<main>`) findet Abweichungen, die Zählungen übersehen.
